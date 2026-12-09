<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Paramètres globaux de l'application (ligner unique) : contacts
 * proviseur / DDFPT et formats d'emails par défaut par audience.
 *
 * Les formats d'emails configurés par l'administrateur (US1) sont
 * stockés dans EmailDomain ; les champs emailFormat* servent de
 * valeurs par défaut tant que la table email_domain est vide.
 */
#[ORM\Entity]
class Parameters
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $provisorName = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $provisorEmail = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $ddfptName = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $ddfptTel = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $ddfptEmail = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $emailFormatStudent = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $emailFormatProf = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProvisorName(): ?string
    {
        return $this->provisorName;
    }

    public function setProvisorName(?string $provisorName): static
    {
        $this->provisorName = $provisorName;

        return $this;
    }

    public function getProvisorEmail(): ?string
    {
        return $this->provisorEmail;
    }

    public function setProvisorEmail(?string $provisorEmail): static
    {
        $this->provisorEmail = $provisorEmail;

        return $this;
    }

    public function getDdfptName(): ?string
    {
        return $this->ddfptName;
    }

    public function setDdfptName(?string $ddfptName): static
    {
        $this->ddfptName = $ddfptName;

        return $this;
    }

    public function getDdfptTel(): ?string
    {
        return $this->ddfptTel;
    }

    public function setDdfptTel(?string $ddfptTel): static
    {
        $this->ddfptTel = $ddfptTel;

        return $this;
    }

    public function getDdfptEmail(): ?string
    {
        return $this->ddfptEmail;
    }

    public function setDdfptEmail(?string $ddfptEmail): static
    {
        $this->ddfptEmail = $ddfptEmail;

        return $this;
    }

    public function getEmailFormatStudent(): ?string
    {
        return $this->emailFormatStudent;
    }

    public function setEmailFormatStudent(?string $emailFormatStudent): static
    {
        $this->emailFormatStudent = $emailFormatStudent;

        return $this;
    }

    public function getEmailFormatProf(): ?string
    {
        return $this->emailFormatProf;
    }

    public function setEmailFormatProf(?string $emailFormatProf): static
    {
        $this->emailFormatProf = $emailFormatProf;

        return $this;
    }
}
