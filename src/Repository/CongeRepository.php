<?php

namespace App\Repository;

use App\Entity\Conge;
use App\Entity\Employe;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class CongeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Conge::class);
    }

    /**
     * @return Conge[]
     */
    public function findActifsPourEmploye(Employe $employe, ?int $excludeId = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->andWhere('c.employe = :employe')
            ->andWhere('c.statut IN (:statuts)')
            ->setParameter('employe', $employe)
            ->setParameter('statuts', ['EN_ATTENTE', 'APPROUVE']);

        if ($excludeId !== null) {
            $qb->andWhere('c.id != :excludeId')->setParameter('excludeId', $excludeId);
        }

        return $qb->getQuery()->getResult();
    }
}
