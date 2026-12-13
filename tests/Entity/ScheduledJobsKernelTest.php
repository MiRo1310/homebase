<?php

namespace App\Tests\Entity;

use App\Entity\ScheduledJob;
use App\Repository\ScheduledJobs\ScheduledJobRepository;
use App\Repository\ScheduledJobs\ScheduleJobByNameSpecification;
use App\ScheduledJob\Service\ScheduledJobService;
use App\Tests\Helper\KernelTestCase;
use Doctrine\ORM\Tools\SchemaValidator;

class ScheduledJobsKernelTest extends KernelTestCase
{
    public function testMappingIsValid(): void
    {
        $em = $this->entityManger();
        $validator = new SchemaValidator($em);

        $errors = $validator->validateClass($em->getClassMetadata(ScheduledJob::class));

        static::assertSame([], $errors);
    }


    public function testRepositoryClass(): void
    {
        $repository = $this->entityManger()->getRepository(ScheduledJob::class);

        static::assertInstanceOf(ScheduledJobRepository::class, $repository);
    }

    public function testTimestampsAreSetOnPersist(): void
    {
        $em = $this->entityManger();
        $name = uniqid("scheduledJob_");
        $scheduledJob = new ScheduledJob($name);
        $scheduledJob->recordRun(false, null);
        $em->persist($scheduledJob);
        $em->flush();
        $em->clear();

        /** @var ScheduledJob $scheduledJob */
        $scheduledJob = $this->get(ScheduledJobRepository::class)->findOneBySpecification(new ScheduleJobByNameSpecification($name));

        static::assertGreaterThan(0, $scheduledJob->getLastRunAt());
    }

    public function testRecordRunSuccess(): void
    {
        $em = $this->entityManger();
        $name = uniqid("scheduledJob_");
        $scheduledJob = new ScheduledJob($name);
        $scheduledJob->recordRun(true, null);
        $em->persist($scheduledJob);
        $em->flush();
        $em->clear();

        /** @var ScheduledJob $scheduledJob */
        $scheduledJob = $this->get(ScheduledJobRepository::class)->findOneBySpecification(new ScheduleJobByNameSpecification($name));

        static::assertGreaterThan(0, $scheduledJob->getLastRunAt());
        static::assertTrue($scheduledJob->isSuccess());
        static::assertNull($scheduledJob->getMessage());
    }

    public function testRecordRunFailureStoresMessage(): void
    {
        $em = $this->entityManger();
        $name = uniqid("scheduledJob_");
        $message = "Error message";
        $scheduledJob = new ScheduledJob($name);
        $scheduledJob->recordRun(false, $message);
        $em->persist($scheduledJob);
        $em->flush();
        $em->clear();

        /** @var ScheduledJob $scheduledJob */
        $scheduledJob = $this->get(ScheduledJobRepository::class)->findOneBySpecification(new ScheduleJobByNameSpecification($name));

        static::assertGreaterThan(0, $scheduledJob->getLastRunAt());
        static::assertFalse($scheduledJob->isSuccess());
        static::assertSame($message, $scheduledJob->getMessage());
    }

    public function testScheduleJobServiceWritesInDB(): void
    {
        $service = $this->get(ScheduledJobService::class);
        $name = uniqid("ServiceJob_");
        $message = "Message";
        $success = true;
        $service->updateJob($name, $success, $message);

        $this->entityManger()->clear();

        /** @var ScheduledJob $scheduledJob */
        $scheduledJob = $this->get(ScheduledJobRepository::class)->findOneBySpecification(new ScheduleJobByNameSpecification($name));

        static::assertGreaterThan(0, $scheduledJob->getLastRunAt());
        static::assertTrue($scheduledJob->isSuccess());
        static::assertSame($message, $scheduledJob->getMessage());
    }
}
