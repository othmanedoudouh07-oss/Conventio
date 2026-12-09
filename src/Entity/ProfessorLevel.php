<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Classe-association entre Professor et Level : un professeur peut
 * couvrir plusieurs niveaux, et être référent sur l'un d'eux.
 */
#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'UNIQ_PROFESSOR_LEVEL', fields: ['professor', 'level'])]
class ProfessorLevel
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'professorLevels')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Professor $professor = null;

    #[ORM\ManyToOne(inversedBy: 'professorLevels')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Level $level = null;

    #[ORM\Column]
    private ?bool $referent = false;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProfessor(): ?Professor
    {
        return $this->professor;
    }

    public function setProfessor(?Professor $professor): static
    {
        $this->professor = $professor;

        return $this;
    }

    public function getLevel(): ?Level
    {
        return $this->level;
    }

    public function setLevel(?Level $level): static
    {
        $this->level = $level;

        return $this;
    }

    public function isReferent(): ?bool
    {
        return $this->referent;
    }

    public function setReferent(bool $referent): static
    {
        $this->referent = $referent;

        return $this;
    }
}
