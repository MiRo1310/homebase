<?php

namespace App\Tests\Entity;

use App\Entity\ReleaseInfo;
use App\Repository\ReleaseInfo\releaseInfoByNameSpecification;
use App\Repository\ReleaseInfo\ReleaseInfoRepository;
use App\Tests\Helper\KernelTestCase;
use Doctrine\ORM\Tools\SchemaValidator;

class ReleaseInfoKernelTest extends KernelTestCase
{
    public function testMappingIsValid(): void
    {
        $em = $this->entityManger();
        $validator = new SchemaValidator($em);

        $errors = $validator->validateClass($em->getClassMetadata(ReleaseInfo::class));

        static::assertSame([], $errors);
    }

    public function testMarkCheckedPersistsValues(): void
    {
        $em = $this->entityManger();
        $name = uniqid("test_");
        $releaseInfo = new ReleaseInfo($name);
        $publishedAt = new \DateTimeImmutable();
        $latestVersion = "10.0.0";
        $releaseInfo->markChecked($latestVersion, $publishedAt);

        $em->persist($releaseInfo);
        $em->flush();

        $releaseInfoRepository = $this->get(ReleaseInfoRepository::class);
        /** @var ReleaseInfo $releaseInfoDb */
        $releaseInfoDb = $releaseInfoRepository->findOneBySpecification(new ReleaseInfoByNameSpecification($name));

        static::assertSame($name, $releaseInfoDb->getName());
        static::assertSame($publishedAt, $releaseInfoDb->getPublishedAt());
        static::assertSame($latestVersion, $releaseInfoDb->getLatestVersion());
        static::assertGreaterThanOrEqual($publishedAt, $releaseInfoDb->getCheckedAt());
    }

    public function testPersistWithoutLatestVersion(): void
    {
        $em = $this->entityManger();
        $name = uniqid("test_");
        $releaseInfo = new ReleaseInfo($name);
        $publishedAt = null;
        $latestVersion = null;
        $releaseInfo->markChecked($latestVersion, $publishedAt);

        $em->persist($releaseInfo);
        $em->flush();

        $releaseInfoRepository = $this->get(ReleaseInfoRepository::class);
        /** @var ReleaseInfo $releaseInfoDb */
        $releaseInfoDb = $releaseInfoRepository->findOneBySpecification(new ReleaseInfoByNameSpecification($name));

        static::assertSame($latestVersion, $releaseInfoDb->getLatestVersion());
    }

    /**
     * Erwartet: Erneutes markChecked() aktualisiert die bestehende Zeile, keine zweite Zeile pro Name.
     */
    public function testSecondCheckUpdatesExistingRow(): void
    {
        $releaseInfoRepository = $this->get(ReleaseInfoRepository::class);
        $em = $this->entityManger();

        $name = uniqid("test_");
        $releaseInfo = new ReleaseInfo($name);
        $publishedAt = new \DateTimeImmutable();
        $latestVersion = "10.0.0";
        $releaseInfo->markChecked($latestVersion, $publishedAt);

        $em->persist($releaseInfo);
        $em->flush();
        $em->clear();

        /** @var ReleaseInfo $releaseInfoDb */
        $releaseInfoDb = $releaseInfoRepository->findOneBySpecification(new ReleaseInfoByNameSpecification($name));

        $newVersion = "11.0.0";
        $releaseInfoDb->markChecked($newVersion, new \DateTimeImmutable());
        $em->flush();
        $em->clear();

        /** @var ReleaseInfo $releaseInfoDb */
        $releaseInfoDb = $releaseInfoRepository->findOneBySpecification(new ReleaseInfoByNameSpecification($name));

        static::assertSame($newVersion, $releaseInfoDb->getLatestVersion());
        static::assertSame(1, count($releaseInfoRepository->findAll()));
    }
}
