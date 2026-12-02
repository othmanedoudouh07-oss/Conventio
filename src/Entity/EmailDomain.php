<?php

namespace App\Entity;

use App\Enum\Audience;
use App\Repository\EmailDomainRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EmailDomainRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_AUDIENCE', fields: ['audience'])]
class EmailDomain
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(enumType: Audience::class)]
    private Audience $audience;

    #[ORM\Column(length: 255)]
    private ?string $domain = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAudience(): Audience
    {
        return $this->audience;
    }

    public function setAudience(Audience $audience): static
    {
        $this->audience = $audience;

        return $this;
    }

    public function getDomain(): ?string
    {
        return $this->domain;
    }

    public function setDomain(string $domain): static
    {
        $this->domain = $domain;

        return $this;
    }
}
