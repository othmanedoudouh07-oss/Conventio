<?php

namespace App\Entity;

use App\Repository\ContratRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Convention de stage : un ContratDate n'a pas de sens sans son
 * Contrat (composition, orphanRemoval) ; le tuteur et
 * l'organisation sont facultatifs le temps de la rédaction.
 */
#[ORM\Entity(repositoryClass: ContratRepository::class)]
class Contrat
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'contrats')]
    private ?Student $student = null;

    #[ORM\ManyToOne(inversedBy: 'contrats')]
    private ?Tutor $tutor = null;

    #[ORM\ManyToOne(inversedBy: 'contrats')]
    private ?Organisation $organisation = null;

    #[ORM\Column(options: ['default' => 0])]
    private ?int $status = 0;

    #[ORM\Column]
    private ?bool $deplacement = false;

    #[ORM\Column]
    private ?bool $transportFeeTaken = false;

    #[ORM\Column]
    private ?bool $lunchTaken = false;

    #[ORM\Column]
    private ?bool $hostTaken = false;

    #[ORM\Column]
    private ?bool $bonus = false;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $workHours = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $plannedActivities = null;

    #[ORM\Column(length: 64, nullable: true, unique: true)]
    private ?string $sharingToken = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $tokenExpDate = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $pdfSigned = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $pdfUnsigned = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $addressInternship = null;

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $postalCodeInternship = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $cityInternship = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $countryInternship = null;

    /**
     * @var Collection<int, ContratDates>
     */
    #[ORM\OneToMany(mappedBy: 'contrat', targetEntity: ContratDates::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $contratDates;

    public function __construct()
    {
        $this->contratDates = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStudent(): ?Student
    {
        return $this->student;
    }

    public function setStudent(?Student $student): static
    {
        $this->student = $student;

        return $this;
    }

    public function getTutor(): ?Tutor
    {
        return $this->tutor;
    }

    public function setTutor(?Tutor $tutor): static
    {
        $this->tutor = $tutor;

        return $this;
    }

    public function getOrganisation(): ?Organisation
    {
        return $this->organisation;
    }

    public function setOrganisation(?Organisation $organisation): static
    {
        $this->organisation = $organisation;

        return $this;
    }

    public function getStatus(): ?int
    {
        return $this->status;
    }

    public function setStatus(int $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function isDeplacement(): ?bool
    {
        return $this->deplacement;
    }

    public function setDeplacement(bool $deplacement): static
    {
        $this->deplacement = $deplacement;

        return $this;
    }

    public function isTransportFeeTaken(): ?bool
    {
        return $this->transportFeeTaken;
    }

    public function setTransportFeeTaken(bool $transportFeeTaken): static
    {
        $this->transportFeeTaken = $transportFeeTaken;

        return $this;
    }

    public function isLunchTaken(): ?bool
    {
        return $this->lunchTaken;
    }

    public function setLunchTaken(bool $lunchTaken): static
    {
        $this->lunchTaken = $lunchTaken;

        return $this;
    }

    public function isHostTaken(): ?bool
    {
        return $this->hostTaken;
    }

    public function setHostTaken(bool $hostTaken): static
    {
        $this->hostTaken = $hostTaken;

        return $this;
    }

    public function isBonus(): ?bool
    {
        return $this->bonus;
    }

    public function setBonus(bool $bonus): static
    {
        $this->bonus = $bonus;

        return $this;
    }

    public function getWorkHours(): ?array
    {
        return $this->workHours;
    }

    public function setWorkHours(?array $workHours): static
    {
        $this->workHours = $workHours;

        return $this;
    }

    public function getPlannedActivities(): ?string
    {
        return $this->plannedActivities;
    }

    public function setPlannedActivities(?string $plannedActivities): static
    {
        $this->plannedActivities = $plannedActivities;

        return $this;
    }

    public function getSharingToken(): ?string
    {
        return $this->sharingToken;
    }

    public function setSharingToken(?string $sharingToken): static
    {
        $this->sharingToken = $sharingToken;

        return $this;
    }

    public function getTokenExpDate(): ?\DateTimeImmutable
    {
        return $this->tokenExpDate;
    }

    public function setTokenExpDate(?\DateTimeImmutable $tokenExpDate): static
    {
        $this->tokenExpDate = $tokenExpDate;

        return $this;
    }

    public function getPdfSigned(): ?string
    {
        return $this->pdfSigned;
    }

    public function setPdfSigned(?string $pdfSigned): static
    {
        $this->pdfSigned = $pdfSigned;

        return $this;
    }

    public function getPdfUnsigned(): ?string
    {
        return $this->pdfUnsigned;
    }

    public function setPdfUnsigned(?string $pdfUnsigned): static
    {
        $this->pdfUnsigned = $pdfUnsigned;

        return $this;
    }

    public function getAddressInternship(): ?string
    {
        return $this->addressInternship;
    }

    public function setAddressInternship(?string $addressInternship): static
    {
        $this->addressInternship = $addressInternship;

        return $this;
    }

    public function getPostalCodeInternship(): ?string
    {
        return $this->postalCodeInternship;
    }

    public function setPostalCodeInternship(?string $postalCodeInternship): static
    {
        $this->postalCodeInternship = $postalCodeInternship;

        return $this;
    }

    public function getCityInternship(): ?string
    {
        return $this->cityInternship;
    }

    public function setCityInternship(?string $cityInternship): static
    {
        $this->cityInternship = $cityInternship;

        return $this;
    }

    public function getCountryInternship(): ?string
    {
        return $this->countryInternship;
    }

    public function setCountryInternship(?string $countryInternship): static
    {
        $this->countryInternship = $countryInternship;

        return $this;
    }

    /**
     * @return Collection<int, ContratDates>
     */
    public function getContratDates(): Collection
    {
        return $this->contratDates;
    }

    public function addContratDate(ContratDates $contratDate): static
    {
        if (!$this->contratDates->contains($contratDate)) {
            $this->contratDates->add($contratDate);
            $contratDate->setContrat($this);
        }

        return $this;
    }

    public function removeContratDate(ContratDates $contratDate): static
    {
        if ($this->contratDates->removeElement($contratDate)) {
            if ($contratDate->getContrat() === $this) {
                $contratDate->setContrat(null);
            }
        }

        return $this;
    }
}
