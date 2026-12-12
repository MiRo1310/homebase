<?php

namespace App\Tests\Entity;

use App\Entity\ScheduledJobs;
use App\Repository\ScheduledJobs\ScheduledJobsRepository;
use App\Repository\ScheduledJobs\ScheduleJobByNameSpecification;
use App\Tests\Helper\KernelTestCase;
use Doctrine\ORM\Tools\SchemaValidator;

class ScheduledJobsKernelTest extends KernelTestCase
{
    public function testMappingIsValid(): void
    {
        $em = $this->entityManger();
        $validator = new SchemaValidator($em);

        $errors = $validator->validateClass($em->getClassMetadata(ScheduledJobs::class));

        static::assertSame([], $errors);
    }


    public function testRepositoryClass(): void
    {
        $repository = $this->entityManger()->getRepository(ScheduledJobs::class);

        static::assertInstanceOf(ScheduledJobsRepository::class, $repository);
    }

    public function testTimestampsAreSetOnPersist(): void
    {
        $em = $this->entityManger();
        $name = uniqid("scheduledJob_");
        $scheduledJob = new ScheduledJobs($name);
        $scheduledJob->recordRun(false, null);
        $em->persist($scheduledJob);
        $em->flush();
        $em->clear();

        /** @var ScheduledJobs $scheduledJob */
        $scheduledJob = $this->get(ScheduledJobsRepository::class)->findOneBySpecification(new ScheduleJobByNameSpecification($name));

        static::assertGreaterThan(0, $scheduledJob->getLastRunAt());
    }

    public function testRecordRunSuccess(): void
    {
        $em = $this->entityManger();
        $name = uniqid("scheduledJob_");
        $scheduledJob = new ScheduledJobs($name);
        $scheduledJob->recordRun(true, null);
        $em->persist($scheduledJob);
        $em->flush();
        $em->clear();

        /** @var ScheduledJobs $scheduledJob */
        $scheduledJob = $this->get(ScheduledJobsRepository::class)->findOneBySpecification(new ScheduleJobByNameSpecification($name));

        static::assertGreaterThan(0, $scheduledJob->getLastRunAt());
        static::assertTrue($scheduledJob->isSuccess());
        static::assertNull($scheduledJob->getMessage());
    }

    public function testRecordRunFailureStoresMessage(): void
    {
        $em = $this->entityManger();
        $name = uniqid("scheduledJob_");
        $message = "Error message";
        $scheduledJob = new ScheduledJobs($name);
        $scheduledJob->recordRun(false, $message);
        $em->persist($scheduledJob);
        $em->flush();
        $em->clear();

        /** @var ScheduledJobs $scheduledJob */
        $scheduledJob = $this->get(ScheduledJobsRepository::class)->findOneBySpecification(new ScheduleJobByNameSpecification($name));

        static::assertGreaterThan(0, $scheduledJob->getLastRunAt());
        static::assertFalse($scheduledJob->isSuccess());
        static::assertSame($message, $scheduledJob->getMessage());
    }
}
