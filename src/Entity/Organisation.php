<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Entreprise accueillant le stage : siège, siret, responsable
 * et assurance.
 */
#[ORM\Entity]
class Organisation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $addressHq = null;

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $postalCodeHq = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $cityHq = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $countryHq = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $website = null;

    #[ORM\Column(length: 14, nullable: true)]
    private ?string $siret = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $respName = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $respFunction = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $respEmail = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $respPhone = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $insuranceName = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $insuranceContract = null;

    /**
     * @var Collection<int, Contrat>
     */
    #[ORM\OneToMany(mappedBy: 'organisation', targetEntity: Contrat::class)]
    private Collection $contrats;

    public function __construct()
    {
        $this->contrats = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getAddressHq(): ?string
    {
        return $this->addressHq;
    }

    public function setAddressHq(?string $addressHq): static
    {
        $this->addressHq = $addressHq;

        return $this;
    }

    public function getPostalCodeHq(): ?string
    {
        return $this->postalCodeHq;
    }

    public function setPostalCodeHq(?string $postalCodeHq): static
    {
        $this->postalCodeHq = $postalCodeHq;

        return $this;
    }

    public function getCityHq(): ?string
    {
        return $this->cityHq;
    }

    public function setCityHq(?string $cityHq): static
    {
        $this->cityHq = $cityHq;

        return $this;
    }

    public function getCountryHq(): ?string
    {
        return $this->countryHq;
    }

    public function setCountryHq(?string $countryHq): static
    {
        $this->countryHq = $countryHq;

        return $this;
    }

    public function getWebsite(): ?string
    {
        return $this->website;
    }

    public function setWebsite(?string $website): static
    {
        $this->website = $website;

        return $this;
    }

    public function getSiret(): ?string
    {
        return $this->siret;
    }

    public function setSiret(?string $siret): static
    {
        $this->siret = $siret;

        return $this;
    }

    public function getRespName(): ?string
    {
        return $this->respName;
    }

    public function setRespName(?string $respName): static
    {
        $this->respName = $respName;

        return $this;
    }

    public function getRespFunction(): ?string
    {
        return $this->respFunction;
    }

    public function setRespFunction(?string $respFunction): static
    {
        $this->respFunction = $respFunction;

        return $this;
    }

    public function getRespEmail(): ?string
    {
        return $this->respEmail;
    }

    public function setRespEmail(?string $respEmail): static
    {
        $this->respEmail = $respEmail;

        return $this;
    }

    public function getRespPhone(): ?string
    {
        return $this->respPhone;
    }

    public function setRespPhone(?string $respPhone): static
    {
        $this->respPhone = $respPhone;

        return $this;
    }

    public function getInsuranceName(): ?string
    {
        return $this->insuranceName;
    }

    public function setInsuranceName(?string $insuranceName): static
    {
        $this->insuranceName = $insuranceName;

        return $this;
    }

    public function getInsuranceContract(): ?string
    {
        return $this->insuranceContract;
    }

    public function setInsuranceContract(?string $insuranceContract): static
    {
        $this->insuranceContract = $insuranceContract;

        return $this;
    }

    /**
     * @return Collection<int, Contrat>
     */
    public function getContrats(): Collection
    {
        return $this->contrats;
    }

    public function addContrat(Contrat $contrat): static
    {
        if (!$this->contrats->contains($contrat)) {
            $this->contrats->add($contrat);
            $contrat->setOrganisation($this);
        }

        return $this;
    }

    public function removeContrat(Contrat $contrat): static
    {
        if ($this->contrats->removeElement($contrat)) {
            if ($contrat->getOrganisation() === $this) {
                $contrat->setOrganisation(null);
            }
        }

        return $this;
    }
}
