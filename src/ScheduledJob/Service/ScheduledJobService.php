<?php

namespace App\ScheduledJob\Service;

use App\Entity\ScheduledJob;
use App\Repository\ScheduledJobs\ScheduledJobRepository;
use App\Repository\ScheduledJobs\ScheduleJobByNameSpecification;
use App\ScheduledJob\Enum\ScheduledCommandType;
use Doctrine\ORM\EntityManagerInterface;

readonly class ScheduledJobService
{

    public function __construct(
        private ScheduledJobRepository $scheduledJobRepository,
        private EntityManagerInterface $entityManager
    )
    {
    }

    public function updateJob(string $name, bool $success, ?string $message = null): ScheduledJob
    {
        $job = $this->scheduledJobRepository->findOneBySpecification(new ScheduleJobByNameSpecification($name));

        if ($job) {
            $job->recordRun($success, $message);
            $this->entityManager->flush();
            return $job;
        }

        $job = new ScheduledJob($name);
        $job->recordRun($success, $message);
        $this->entityManager->persist($job);
        $this->entityManager->flush();

        return $job;
    }

    public function getScheduledJobByName(ScheduledCommandType $jobType): ScheduledJob|null
    {
        return $this->scheduledJobRepository->findOneBySpecification(new ScheduleJobByNameSpecification($jobType->value));
    }
}
