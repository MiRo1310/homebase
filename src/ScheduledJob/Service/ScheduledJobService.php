<?php

namespace App\ScheduledJob\Service;

use App\Entity\ScheduledJob;
use App\Enum\ChannelType;
use App\Enum\CommandType;
use App\Enum\LevelType;
use App\Log\Service\LogService;
use App\Repository\ScheduledJob\ScheduledJobRepository;
use App\Repository\ScheduledJob\ScheduleJobByNameSpecification;
use Doctrine\ORM\EntityManagerInterface;

readonly class ScheduledJobService
{

    public function __construct(
        private ScheduledJobRepository $scheduledJobRepository,
        private EntityManagerInterface $entityManager,
        private LogService             $logService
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
        if (!$success) {
            $this->logService->add(LevelType::Error, ChannelType::Schedule, $message ?? "Error in schedule run");
        }
        $this->entityManager->persist($job);
        $this->entityManager->flush();

        return $job;
    }

    public function getScheduledJobByName(CommandType $jobType): ScheduledJob|null
    {
        return $this->scheduledJobRepository->findOneBySpecification(new ScheduleJobByNameSpecification($jobType->value));
    }
}
