<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Repository\NotificationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/notifications')]
#[IsGranted('ROLE_USER')]
class NotificationController extends AbstractController
{
    #[Route('/mark-all-read', name: 'app_notifications_mark_all_read', methods: ['POST'])]
    public function markAllRead(NotificationRepository $notificationRepo): JsonResponse
    {
        $user = $this->getUser();
        if ($user instanceof Utilisateur) {
            $notificationRepo->markAllReadForUser($user);
        }

        return new JsonResponse(['ok' => true]);
    }
}
