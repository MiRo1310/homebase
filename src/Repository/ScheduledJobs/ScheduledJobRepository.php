<?php

namespace App\Repository\ScheduledJobs;

use App\Entity\ScheduledJob;
use App\Repository\SpecificationRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends SpecificationRepository<ScheduledJob>
 */
class ScheduledJobRepository extends SpecificationRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ScheduledJob::class);
    }
}
