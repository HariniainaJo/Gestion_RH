<?php

namespace App\Repository;

use App\Entity\Notification;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Notification>
 */
class NotificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Notification::class);
    }

    /**
     * @return Notification[]
     */
    public function findRecentForUser(Utilisateur $utilisateur, int $limit = 6): array
    {
        return $this->findBy(['utilisateur' => $utilisateur], ['dateCreation' => 'DESC'], $limit);
    }

    public function countUnreadForUser(Utilisateur $utilisateur): int
    {
        return (int) $this->count(['utilisateur' => $utilisateur, 'lu' => false]);
    }

    public function markAllReadForUser(Utilisateur $utilisateur): void
    {
        $this->createQueryBuilder('n')
            ->update()
            ->set('n.lu', ':lu')
            ->where('n.utilisateur = :utilisateur')
            ->andWhere('n.lu = false')
            ->setParameter('lu', true)
            ->setParameter('utilisateur', $utilisateur)
            ->getQuery()
            ->execute();
    }
}
