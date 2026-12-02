<?php

namespace App\Repository;

use App\Entity\EmailDomain;
use App\Enum\Audience;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EmailDomain>
 */
class EmailDomainRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EmailDomain::class);
    }

    public function findOneByAudience(Audience $audience): ?EmailDomain
    {
        return $this->findOneBy(['audience' => $audience]);
    }
}
