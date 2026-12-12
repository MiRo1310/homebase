<?php

namespace App\Repository\ScheduledJobs;

use App\Entity\ScheduledJobs;
use App\Repository\SpecificationRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends SpecificationRepository<ScheduledJobs>
 */
class ScheduledJobsRepository extends SpecificationRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ScheduledJobs::class);
    }
}
