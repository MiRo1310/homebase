<?php

namespace App\Repository\ReleaseInfo;

use App\Entity\ReleaseInfo;
use App\Repository\SpecificationRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends SpecificationRepository<ReleaseInfo>
 */
class ReleaseInfoRepository extends SpecificationRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ReleaseInfo::class);
    }
}
