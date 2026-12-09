<?php

namespace App\Service;

use App\Entity\EmailDomain;
use App\Entity\Parameters;
use App\Enum\Audience;
use App\Repository\EmailDomainRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Résout le domaine d'email attendu pour chaque audience.
 * Ordre de priorité : table email_domain (paramétrage admin US1),
 * puis table parameters (emailFormatStudent / emailFormatProf),
 * puis les valeurs par défaut.
 */
class EmailDomainService
{
    public const DEFAULT_DOMAINS = [
        Audience::Student->value => 'lycee-faure.fr',
        Audience::Professor->value => 'ac-grenoble.fr',
    ];

    public function __construct(
        private readonly EmailDomainRepository $repository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function getDomain(Audience $audience): string
    {
        $configured = $this->repository->findOneByAudience($audience)?->getDomain();
        if (null !== $configured) {
            return $configured;
        }

        $parameters = $this->entityManager->getRepository(Parameters::class)->findOneBy([]);
        $fromParameters = Audience::Student === $audience
            ? $parameters?->getEmailFormatStudent()
            : $parameters?->getEmailFormatProf();
        if (null !== $fromParameters && '' !== $fromParameters) {
            return $fromParameters;
        }

        return self::DEFAULT_DOMAINS[$audience->value];
    }

    /**
     * @return array<string, string> audience => domaine
     */
    public function getDomains(): array
    {
        return [
            Audience::Student->value => $this->getDomain(Audience::Student),
            Audience::Professor->value => $this->getDomain(Audience::Professor),
        ];
    }

    /**
     * Retourne l'audience correspondant à l'email, ou null si le domaine
     * ne correspond ni à un étudiant ni à un professeur.
     */
    public function resolveAudience(string $email): ?Audience
    {
        foreach ([Audience::Student, Audience::Professor] as $audience) {
            if (str_ends_with(strtolower($email), '@'.$this->getDomain($audience))) {
                return $audience;
            }
        }

        return null;
    }

    /**
     * Message décrivant la règle de format des emails, pour l'alerte
     * affichée en cas d'adresse invalide.
     */
    public function getRuleMessage(): string
    {
        return sprintf(
            'L\'email doit être au format @%s (Étudiant) ou @%s (Professeur).',
            $this->getDomain(Audience::Student),
            $this->getDomain(Audience::Professor),
        );
    }
}
