<?php

namespace App\Controller;

use App\Entity\Employe;
use App\Entity\Utilisateur;
use App\Repository\EmployeRepository;
use App\Repository\RoleRepository;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/employes')]
#[IsGranted('ROLE_USER')]
class EmployeController extends AbstractController
{
    #[Route('/', name: 'app_employe_index', methods: ['GET'])]
    public function index(EmployeRepository $employeRepository): Response
    {
        return $this->render('employe/index.html.twig', [
            'employes' => $employeRepository->findAll(),
        ]);
    }

    #[Route('/export', name: 'app_employe_export', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function export(EmployeRepository $employeRepo): Response
    {
        $employes = $employeRepo->findAll();
        $csv = "ID;Nom;Prenom;Email;Poste;Statut\n";
        
        foreach ($employes as $emp) {
            $csv .= sprintf(
                "%s;%s;%s;%s;%s;%s\n",
                $emp->getId(),
                $emp->getNom(),
                $emp->getPrenom(),
                $emp->getEmail(),
                $emp->getPoste()->getLibelle(),
                $emp->getStatut()
            );
        }

        $response = new Response($csv);
        $response->headers->set('Content-Type', 'text/csv');
        $response->headers->set('Content-Disposition', 'attachment; filename="employes_export.csv"');

        return $response;
    }

    #[Route('/import', name: 'app_employe_import', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function import(
        Request $request,
        EntityManagerInterface $em,
        \App\Repository\PosteRepository $posteRepo,
        \App\Service\FileUploader $fileUploader,
        UserPasswordHasherInterface $passwordHasher,
        RoleRepository $roleRepo,
        UtilisateurRepository $utilisateurRepo,
        EmployeRepository $employeRepo
    ): Response {
        if ($request->isMethod('POST')) {
            $csvFile = $request->files->get('csv_file');
            if ($csvFile) {
                $fileHandle = fopen($csvFile->getPathname(), 'r');
                $header = fgetcsv($fileHandle, 0, ';'); // Skip header
                $roleEmploye = $roleRepo->findOneBy(['nomRole' => 'EMPLOYE']);
                $credentials = [];
                $skipped = [];

                while (($row = fgetcsv($fileHandle, 0, ';')) !== false) {
                    // Mapping: nom;prenom;email;contact;date_naissance;adresse;situation_matrimoniale;date_embauche;poste;photo_profil_url;photo_cin_url;cv_url
                    if (count($row) < 9) continue;

                    if (!empty($row[2]) && $employeRepo->findOneBy(['email' => $row[2]])) {
                        $skipped[] = sprintf('%s %s (email %s déjà utilisé)', $row[0], $row[1], $row[2]);
                        continue;
                    }

                    $employe = new Employe();
                    $employe->setNom($row[0]);
                    $employe->setPrenom($row[1]);
                    $employe->setEmail($row[2]);
                    $employe->setContact($row[3]);
                    $employe->setDateNaissance(new \DateTime($row[4]));
                    $employe->setAdresse($row[5]);
                    $employe->setSituationMatrimoniale($row[6]);
                    $employe->setDateEmbauche(new \DateTime($row[7]));
                    $employe->setStatut('Actif');

                    // Poste
                    $posteLibelle = $row[8];
                    $poste = $posteRepo->findOneBy(['libelle' => $posteLibelle]);
                    if (!$poste) {
                        $poste = new \App\Entity\Poste();
                        $poste->setLibelle($posteLibelle);
                        $em->persist($poste);
                        $em->flush(); // Flush info to query it next time if needed or simply persist
                    }
                    $employe->setPoste($poste);

                    // Files Download
                    $uploadDir = $fileUploader->getTargetDirectory();

                    if (!empty($row[9])) {
                        $fileName = $this->downloadFile($row[9], $uploadDir);
                        if ($fileName) $employe->setPhotoProfil($fileName);
                    }
                    if (!empty($row[10])) {
                        $fileName = $this->downloadFile($row[10], $uploadDir);
                        if ($fileName) $employe->setPhotoCin($fileName);
                    }
                    if (!empty($row[11])) {
                        $fileName = $this->downloadFile($row[11], $uploadDir);
                        if ($fileName) $employe->setCvFichier($fileName);
                    }

                    // Compte utilisateur automatique pour chaque employé importé
                    $username = $this->generateUniqueUsername($row[0], $row[1], $row[2], $utilisateurRepo);
                    $plainPassword = substr(bin2hex(random_bytes(6)), 0, 10);

                    $utilisateur = new Utilisateur();
                    $utilisateur->setUsername($username);
                    $utilisateur->setPassword($passwordHasher->hashPassword($utilisateur, $plainPassword));
                    $utilisateur->setRole($roleEmploye);
                    $employe->setUtilisateur($utilisateur);

                    $credentials[] = sprintf('%s %s — %s / %s', $row[0], $row[1], $username, $plainPassword);

                    $em->persist($utilisateur);
                    $em->persist($employe);
                }
                fclose($fileHandle);
                $em->flush();
                $message = 'Importation terminée. Comptes créés : ' . implode(' | ', $credentials);
                if ($skipped) {
                    $message .= ' — Lignes ignorées (email déjà existant) : ' . implode(' | ', $skipped);
                }
                $this->addFlash('success', $message);
                return $this->redirectToRoute('app_employe_index');
            }
        }

        return $this->render('employe/import.html.twig');
    }

    private function validateEmployeDates(Employe $employe, \Symfony\Component\Form\FormInterface $form): bool
    {
        $valid = true;

        $naissance = $employe->getDateNaissance();
        if ($naissance) {
            $ageMinimum = (new \DateTime())->modify('-18 years');
            if ($naissance > $ageMinimum) {
                $form->get('dateNaissance')->addError(new FormError("L'employé doit avoir au moins 18 ans."));
                $valid = false;
            }
        }

        $embauche = $employe->getDateEmbauche();
        if ($embauche) {
            $dateMinimale = new \DateTime('2025-12-01');
            if ($embauche < $dateMinimale) {
                $form->get('dateEmbauche')->addError(new FormError("La date d'embauche ne peut pas être antérieure à décembre 2025."));
                $valid = false;
            }
        }

        return $valid;
    }

    private function generateUniqueUsername(string $nom, string $prenom, ?string $email, UtilisateurRepository $utilisateurRepo): string
    {
        $base = null;
        if ($email && str_contains($email, '@')) {
            $base = strtolower(substr($email, 0, strpos($email, '@')));
        } else {
            $base = strtolower($prenom . '.' . $nom);
        }

        $base = preg_replace('/[^a-z0-9.]/', '', str_replace(' ', '.', $base));
        $base = $base !== '' ? $base : 'employe';

        $username = $base;
        $suffix = 1;
        while ($utilisateurRepo->findOneBy(['username' => $username])) {
            $username = $base . $suffix;
            $suffix++;
        }

        return $username;
    }

    private function downloadFile(string $url, string $targetDir): ?string
    {
        try {
            $content = file_get_contents($url);
            if ($content === false) return null;

            // Guess extension or default to jpg/pdf?
            // Simple way: get extension from url or default
            $pathInfo = pathinfo(parse_url($url, PHP_URL_PATH));
            $extension = $pathInfo['extension'] ?? 'bin';
            if (str_contains($extension, 'php')) $extension = 'txt'; // Sec

            $fileName = uniqid() . '.' . $extension;
            file_put_contents($targetDir . '/' . $fileName, $content);
            
            return $fileName;
        } catch (\Exception $e) {
            return null;
        }
    }


    #[Route('/new', name: 'app_employe_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        \App\Service\FileUploader $fileUploader,
        UserPasswordHasherInterface $passwordHasher,
        RoleRepository $roleRepo,
        UtilisateurRepository $utilisateurRepo,
        EmployeRepository $employeRepo
    ): Response {
        $employe = new Employe();
        $isTrueAdmin = in_array('ROLE_ADMIN', $this->getUser()->getRoles(), true);
        $form = $this->createForm(\App\Form\EmployeType::class, $employe, ['allow_rh_toggle' => $isTrueAdmin]);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                $username = trim((string) $form->get('username')->getData());
                $email = $employe->getEmail();
                $hasError = !$this->validateEmployeDates($employe, $form);

                if ($email && $employeRepo->findOneBy(['email' => $email])) {
                    $form->get('email')->addError(new FormError('Cet email est déjà utilisé par un autre employé.'));
                    $hasError = true;
                }

                if ($username === '' || $utilisateurRepo->findOneBy(['username' => $username])) {
                    $form->get('username')->addError(new FormError('Cet identifiant est vide ou déjà utilisé.'));
                    $hasError = true;
                }

                if ($hasError) {
                    // les erreurs ci-dessus seront affichées via le re-rendu du formulaire plus bas
                } else {
                    /** @var UploadedFile $photoFile */
                    $photoFile = $form->get('photoProfilFile')->getData();
                    if ($photoFile) {
                        $employe->setPhotoProfil($fileUploader->upload($photoFile));
                    }

                    /** @var UploadedFile $cinFile */
                    $cinFile = $form->get('photoCinFile')->getData();
                    if ($cinFile) {
                        $employe->setPhotoCin($fileUploader->upload($cinFile));
                    }

                    /** @var UploadedFile $cvFile */
                    $cvFile = $form->get('cvFile')->getData();
                    if ($cvFile) {
                        $employe->setCvFichier($fileUploader->upload($cvFile));
                    }

                    $plainPassword = trim((string) $form->get('motDePasse')->getData());
                    if ($plainPassword === '') {
                        $plainPassword = substr(bin2hex(random_bytes(6)), 0, 10);
                    }

                    $roleName = ($isTrueAdmin && $form->has('isRh') && $form->get('isRh')->getData()) ? 'RH' : 'EMPLOYE';

                    $utilisateur = new Utilisateur();
                    $utilisateur->setUsername($username);
                    $utilisateur->setPassword($passwordHasher->hashPassword($utilisateur, $plainPassword));
                    $utilisateur->setRole($roleRepo->findOneBy(['nomRole' => $roleName]));

                    $employe->setUtilisateur($utilisateur);

                    $entityManager->persist($utilisateur);
                    $entityManager->persist($employe);
                    $entityManager->flush();

                    $this->addFlash('success', sprintf(
                        "Employé créé avec son compte de connexion. Identifiant : %s — Mot de passe : %s (à transmettre à l'employé, il ne sera plus affiché par la suite).",
                        $username,
                        $plainPassword
                    ));

                    return $this->redirectToRoute('app_employe_index', [], Response::HTTP_SEE_OTHER);
                }
            }

            return $this->render('employe/new.html.twig', [
                'employe' => $employe,
                'form' => $form->createView(),
            ], new Response(null, 422));
        }

        return $this->render('employe/new.html.twig', [
            'employe' => $employe,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'app_employe_show', methods: ['GET'])]
    #[IsGranted('EMPLOYE_VIEW', 'employe')]
    public function show(Employe $employe): Response
    {
        return $this->render('employe/show.html.twig', [
            'employe' => $employe,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_employe_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(
        Request $request,
        Employe $employe,
        EntityManagerInterface $entityManager,
        \App\Service\FileUploader $fileUploader,
        UserPasswordHasherInterface $passwordHasher,
        RoleRepository $roleRepo,
        UtilisateurRepository $utilisateurRepo,
        EmployeRepository $employeRepo
    ): Response {
        $isTrueAdmin = in_array('ROLE_ADMIN', $this->getUser()->getRoles(), true);
        $form = $this->createForm(\App\Form\EmployeType::class, $employe, ['allow_rh_toggle' => $isTrueAdmin]);

        $existingUtilisateur = $employe->getUtilisateur();
        if ($existingUtilisateur) {
            $form->get('username')->setData($existingUtilisateur->getUsername());
            if ($form->has('isRh')) {
                $form->get('isRh')->setData($existingUtilisateur->getRole()?->getNomRole() === 'RH');
            }
        }

        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                $username = trim((string) $form->get('username')->getData());
                $conflict = $username === '' ? null : $utilisateurRepo->findOneBy(['username' => $username]);
                $usernameTaken = $conflict && (!$existingUtilisateur || $conflict->getId() !== $existingUtilisateur->getId());

                $email = $employe->getEmail();
                $emailConflict = $email ? $employeRepo->findOneBy(['email' => $email]) : null;
                $emailTaken = $emailConflict && $emailConflict->getId() !== $employe->getId();

                $hasError = !$this->validateEmployeDates($employe, $form);

                if ($emailTaken) {
                    $form->get('email')->addError(new FormError('Cet email est déjà utilisé par un autre employé.'));
                    $hasError = true;
                }

                if ($username === '' || $usernameTaken) {
                    $form->get('username')->addError(new FormError('Cet identifiant est vide ou déjà utilisé.'));
                    $hasError = true;
                }

                if ($hasError) {
                    // les erreurs ci-dessus seront affichées via le re-rendu du formulaire plus bas
                } else {
                    /** @var UploadedFile $photoFile */
                    $photoFile = $form->get('photoProfilFile')->getData();
                    if ($photoFile) {
                        $employe->setPhotoProfil($fileUploader->upload($photoFile));
                    }

                    /** @var UploadedFile $cinFile */
                    $cinFile = $form->get('photoCinFile')->getData();
                    if ($cinFile) {
                        $employe->setPhotoCin($fileUploader->upload($cinFile));
                    }

                    /** @var UploadedFile $cvFile */
                    $cvFile = $form->get('cvFile')->getData();
                    if ($cvFile) {
                        $employe->setCvFichier($fileUploader->upload($cvFile));
                    }

                    $utilisateur = $existingUtilisateur ?? new Utilisateur();
                    $utilisateur->setUsername($username);

                    $plainPasswordInput = trim((string) $form->get('motDePasse')->getData());
                    $plainPasswordToShow = null;
                    if ($plainPasswordInput !== '') {
                        $utilisateur->setPassword($passwordHasher->hashPassword($utilisateur, $plainPasswordInput));
                        $plainPasswordToShow = $plainPasswordInput;
                    } elseif (!$existingUtilisateur) {
                        $generated = substr(bin2hex(random_bytes(6)), 0, 10);
                        $utilisateur->setPassword($passwordHasher->hashPassword($utilisateur, $generated));
                        $plainPasswordToShow = $generated;
                    }

                    if ($isTrueAdmin && $form->has('isRh')) {
                        $roleName = $form->get('isRh')->getData() ? 'RH' : 'EMPLOYE';
                        $utilisateur->setRole($roleRepo->findOneBy(['nomRole' => $roleName]));
                    } elseif (!$utilisateur->getRole()) {
                        $utilisateur->setRole($roleRepo->findOneBy(['nomRole' => 'EMPLOYE']));
                    }

                    $employe->setUtilisateur($utilisateur);

                    $entityManager->persist($utilisateur);
                    $entityManager->flush();

                    if ($plainPasswordToShow !== null) {
                        $this->addFlash('success', sprintf(
                            "Employé mis à jour. Identifiant : %s — Mot de passe : %s (à transmettre à l'employé, il ne sera plus affiché par la suite).",
                            $username,
                            $plainPasswordToShow
                        ));
                    } else {
                        $this->addFlash('success', 'Employé mis à jour.');
                    }

                    return $this->redirectToRoute('app_employe_index', [], Response::HTTP_SEE_OTHER);
                }
            }

            return $this->render('employe/edit.html.twig', [
                'employe' => $employe,
                'form' => $form->createView(),
            ], new Response(null, 422));
        }

        return $this->render('employe/edit.html.twig', [
            'employe' => $employe,
            'form' => $form->createView(),
        ]);
    }


    #[Route('/{id}/delete', name: 'app_employe_delete', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Request $request, Employe $employe, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$employe->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($employe);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_employe_index', [], Response::HTTP_SEE_OTHER);
    }

}
