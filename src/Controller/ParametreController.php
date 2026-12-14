<?php

namespace App\Controller;

use App\Form\ParametreRhType;
use App\Repository\ParametreRhRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/parametres')]
#[IsGranted('ROLE_ADMIN')]
class ParametreController extends AbstractController
{
    #[Route('/', name: 'app_parametres', methods: ['GET', 'POST'])]
    public function index(Request $request, ParametreRhRepository $parametreRepo, EntityManagerInterface $entityManager): Response
    {
        $parametre = $parametreRepo->getOrCreate();
        $form = $this->createForm(ParametreRhType::class, $parametre);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Paramètres mis à jour.');
            return $this->redirectToRoute('app_parametres');
        }

        return $this->render('parametre/index.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
