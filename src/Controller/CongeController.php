<?php

namespace App\Controller;

use App\Entity\Conge;
use App\Entity\Notification;
use App\Repository\CongeRepository;
use App\Repository\EmployeRepository;
use App\Repository\ParametreRhRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/conges')]
#[IsGranted('ROLE_USER')]
class CongeController extends AbstractController
{
    #[Route('/', name: 'app_conge_index')]
    public function index(CongeRepository $congeRepository, EmployeRepository $employeRepo): Response
    {
        if ($this->isGranted('ROLE_ADMIN')) {
            $conges = $congeRepository->findAll();
        } else {
            $employe = $employeRepo->findOneBy(['utilisateur' => $this->getUser()]);
            $conges = $employe ? $congeRepository->findBy(['employe' => $employe], ['dateDemande' => 'DESC']) : [];
        }

        return $this->render('conge/index.html.twig', [
            'conges' => $conges,
        ]);
    }

    #[Route('/new', name: 'app_conge_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, EmployeRepository $employeRepo, CongeRepository $congeRepo, ParametreRhRepository $parametreRepo): Response
    {
        $conge = new Conge();
        $lockedEmploye = null;

        if (!$this->isGranted('ROLE_ADMIN')) {
            $lockedEmploye = $employeRepo->findOneBy(['utilisateur' => $this->getUser()]);
            if ($lockedEmploye) {
                $conge->setEmploye($lockedEmploye);
            }
        }

        $form = $this->createForm(\App\Form\CongeType::class, $conge, ['locked_employe' => $lockedEmploye]);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if (!$this->isGranted('ROLE_ADMIN') && !$lockedEmploye) {
                $form->addError(new FormError('Aucun employé n\'est associé à votre compte.'));
            }

            if ($form->isValid()) {
                $employe = $conge->getEmploye();
                $joursDemandes = $conge->getDateDebut() && $conge->getDateFin()
                    ? $conge->getDateDebut()->diff($conge->getDateFin())->days + 1
                    : 0;

                $tauxMensuel = (float) $parametreRepo->getOrCreate()->getCongeParMois();
                $moisAnciennete = $employe && $employe->getDateEmbauche()
                    ? max(0, (new \DateTime())->diff($employe->getDateEmbauche())->y * 12 + (new \DateTime())->diff($employe->getDateEmbauche())->m)
                    : 0;
                $soldeAccumule = $moisAnciennete * $tauxMensuel;

                $joursDejaPris = 0;
                if ($employe) {
                    foreach ($congeRepo->findActifsPourEmploye($employe) as $autreConge) {
                        $joursDejaPris += $autreConge->getDateDebut()->diff($autreConge->getDateFin())->days + 1;
                    }
                }

                if (($joursDejaPris + $joursDemandes) > $soldeAccumule) {
                    $disponible = max(0, $soldeAccumule - $joursDejaPris);
                    $form->addError(new FormError(sprintf(
                        'Solde de congé insuffisant : %s jour(s) disponible(s) sur %s demandé(s).',
                        rtrim(rtrim(number_format($disponible, 1), '0'), '.'),
                        $joursDemandes
                    )));
                }
            }

            if ($form->isValid()) {
                $entityManager->persist($conge);
                $entityManager->flush();
                return $this->redirectToRoute('app_conge_index');
            }

            return $this->render('conge/new.html.twig', [
                'form' => $form->createView(),
            ], new Response(null, 422));
        }

        return $this->render('conge/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/approve', name: 'app_conge_approve', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function approve(Conge $conge, EntityManagerInterface $entityManager, \App\Service\NotificationService $notifService): Response
    {
        $conge->setStatut('APPROUVE');
        $conge->setDateValidation(new \DateTime());
        $this->notifyEmploye($conge, 'APPROUVÉE', 'success', $entityManager);
        $entityManager->flush();

        if ($conge->getEmploye()->getEmail()) {
            $notifService->sendLeaveNotification($conge->getEmploye()->getEmail(), $conge->getEmploye()->getNom(), 'APPROUVÉE');
        }

        return $this->redirectToRoute('app_conge_index');
    }

    #[Route('/{id}/refuse', name: 'app_conge_refuse', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function refuse(Conge $conge, EntityManagerInterface $entityManager, \App\Service\NotificationService $notifService): Response
    {
        $conge->setStatut('REFUSE');
        $conge->setDateValidation(new \DateTime());
        $this->notifyEmploye($conge, 'REFUSÉE', 'danger', $entityManager);
        $entityManager->flush();

        if ($conge->getEmploye()->getEmail()) {
            $notifService->sendLeaveNotification($conge->getEmploye()->getEmail(), $conge->getEmploye()->getNom(), 'REFUSÉE');
        }

        return $this->redirectToRoute('app_conge_index');
    }

    #[Route('/{id}/edit', name: 'app_conge_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(Request $request, Conge $conge, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(\App\Form\CongeType::class, $conge);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            return $this->redirectToRoute('app_conge_index');
        }

        return $this->render('conge/edit.html.twig', [
            'conge' => $conge,
            'form' => $form->createView(),
        ]);
    }

    private function notifyEmploye(Conge $conge, string $statutLabel, string $type, EntityManagerInterface $entityManager): void
    {
        $utilisateur = $conge->getEmploye()?->getUtilisateur();
        if (!$utilisateur) {
            return;
        }

        $notification = new Notification();
        $notification->setUtilisateur($utilisateur);
        $notification->setType($type);
        $notification->setMessage(sprintf(
            'Votre demande de congé du %s au %s a été %s.',
            $conge->getDateDebut()->format('d/m/Y'),
            $conge->getDateFin()->format('d/m/Y'),
            $statutLabel
        ));
        $entityManager->persist($notification);
    }
}
