<?php

namespace App\Repository\OsVersionSupport;

use App\Entity\OsVersionSupport;
use App\Repository\SpecificationRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends SpecificationRepository<OsVersionSupport>
 */
class OsVersionSupportRepository extends SpecificationRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OsVersionSupport::class);
    }

    /** @return array<string> */
    public function findDistinctOsIds(): array
    {
        return $this->createQueryBuilder('o')
            ->select('DISTINCT o.osId')
            ->andWhere('o.osId IS NOT NULL')
            ->getQuery()
            ->getSingleColumnResult();
    }
}
