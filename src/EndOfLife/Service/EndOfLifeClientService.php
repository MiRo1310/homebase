<?php

namespace App\EndOfLife\Service;

use App\EndOfLife\DeviceStatus;
use App\Entity\Device;
use App\Entity\OsVersionSupport;
use App\Enum\ChannelType;
use App\Enum\LevelType;
use App\Log\Service\LogService;
use App\Repository\DeviceResource\DeviceResourceRepository;
use App\Repository\OsVersionSupport\OsVersionByNameAndOsIdSpecification;
use App\Repository\OsVersionSupport\OsVersionSupportRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class EndOfLifeClientService
{
    const API_URL = "https://endoflife.date/api/v1/products/";

    public function __construct(
        private readonly HttpClientInterface        $httpClient,
        private readonly LogService                 $logService,
        private readonly EntityManagerInterface     $entityManager,
        private readonly OsVersionSupportRepository $osVersionSupportRepository,
        private readonly DeviceResourceRepository   $deviceResourceRepository
    )
    {
    }

    private function fetchEndOfLifeForOs(string $osId): ?ResponseInterface
    {
        try {

            return $this->httpClient->request("GET", self::API_URL . $osId);
        } catch (\Throwable $exception) {
            $this->logService->add(LevelType::Error, ChannelType::EndOfLifeFetch, $exception->getMessage(), null, null, $exception);
            return null;
        }
    }

    public function updateEolByOsId(string $osId): void
    {
        $releases = $this->fetchEndOfLifeForOs($osId)?->toArray()["result"]["releases"] ?? [];

        foreach ($releases as $release) {

            $name = $release["name"];
            $version = $this->osVersionSupportRepository->findOneBySpecification(new OsVersionByNameAndOsIdSpecification($name, $osId));
            $isLts = $release["isLts"] ?? false;
            $codeName = $release["codename"] ?? null;
            $eolFrom = $release["eolFrom"] ? new \DateTimeImmutable($release["eolFrom"]) : null;
            $releaseDate = new \DateTimeImmutable($release["releaseDate"]);
            if ($version) {
                $version->setCodeName($codeName);
                $version->setEolFrom($eolFrom);
                $version->setIsLts($isLts);
                $version->setReleaseDate($releaseDate);

                $this->entityManager->flush();
                continue;
            }

            $version = new OsVersionSupport($osId, $name, $isLts, $releaseDate, $eolFrom, $codeName);

            $this->entityManager->persist($version);
            $this->entityManager->flush();
        }
    }

    public function updateAllReleasesForDevices(): void
    {
        $osIds = $this->deviceResourceRepository->findDistinctOsIds();
        foreach ($osIds as $osId) {
            $this->updateEolByOsId($osId);
        }
    }

    /**
     * @param Device[] $devices
     * @return array<string, DeviceStatus>
     */
    public function statusForDevices(array $devices): array
    {
        $versions = $this->osVersionSupportRepository->findBy([], ["releaseDate" => "DESC"]);
        /** @var array<string, DeviceStatus> $statuses */
        $statuses = [];
        foreach ($devices as $device) {
            $statuses[$device->getName()] = new DeviceStatus($this->getOsVersionForDevice($device, $versions, false), $this->getOsVersionForDevice($device, $versions));
        }
        return $statuses;
    }

    /**
     * @param Device $device
     * @param array<OsVersionSupport> $versions
     * @param bool $current
     * @return OsVersionSupport|null
     */
    private function getOsVersionForDevice(Device $device, array $versions, bool $current = true): OsVersionSupport|null
    {
        $deviceResource = $device->getResource();

        if (!$deviceResource) {
            return null;
        }

        $list = array_values($current ?
            array_filter($versions, fn(OsVersionSupport $version) => $version->getOsId() === $deviceResource->getOsId() && $version->getName() === $deviceResource->getOsVersionId()) :
            array_filter($versions, fn(OsVersionSupport $version) => $version->getOsId() === $deviceResource->getOsId()));

        if (count($list) > 0) {
            return $list[0];
        }

        return null;
    }
}
