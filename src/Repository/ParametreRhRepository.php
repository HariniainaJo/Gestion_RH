<?php

namespace App\Repository;

use App\Entity\ParametreRh;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ParametreRh>
 */
class ParametreRhRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ParametreRh::class);
    }

    public function getOrCreate(): ParametreRh
    {
        $parametre = $this->findOneBy([]);

        if (!$parametre) {
            $parametre = new ParametreRh();
            $em = $this->getEntityManager();
            $em->persist($parametre);
            $em->flush();
        }

        return $parametre;
    }
}
