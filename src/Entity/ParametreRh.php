<?php

namespace App\Entity;

use App\Repository\ParametreRhRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ParametreRhRepository::class)]
#[ORM\Table(name: 'parametre_rh')]
class ParametreRh
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_parametre')]
    private ?int $id = null;

    #[ORM\Column(name: 'conge_par_mois', type: 'decimal', precision: 3, scale: 1, options: ['default' => '2.5'])]
    private ?string $congeParMois = '2.5';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCongeParMois(): ?string
    {
        return $this->congeParMois;
    }

    public function setCongeParMois(string $congeParMois): static
    {
        $this->congeParMois = $congeParMois;

        return $this;
    }
}
