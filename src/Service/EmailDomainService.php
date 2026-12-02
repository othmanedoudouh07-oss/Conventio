<?php

namespace App\Service;

use App\Entity\EmailDomain;
use App\Enum\Audience;
use App\Repository\EmailDomainRepository;

/**
 * Résout le domaine d'email attendu pour chaque audience.
 * Les valeurs par défaut s'appliquent tant que l'administrateur
 * n'a pas configuré la table email_domain (US1).
 */
class EmailDomainService
{
    public const DEFAULT_DOMAINS = [
        Audience::Student->value => 'lycee-faure.fr',
        Audience::Professor->value => 'ac-grenoble.fr',
    ];

    public function __construct(private readonly EmailDomainRepository $repository)
    {
    }

    public function getDomain(Audience $audience): string
    {
        $configured = $this->repository->findOneByAudience($audience)?->getDomain();

        return $configured ?? self::DEFAULT_DOMAINS[$audience->value];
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
