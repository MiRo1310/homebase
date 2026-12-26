<?php

declare(strict_types=1);

namespace App\Dashboard\Controller;

use App\AppController;
use App\EndOfLife\DeviceStatus;
use App\EndOfLife\Service\EndOfLifeClientService;
use App\Entity\Device;
use App\Enum\CommandType;
use App\Enum\LevelType;
use App\Release\Enum\Application;
use App\Release\Service\ReleaseService;
use App\Repository\Device\DeviceRepository;
use App\Repository\Device\DeviceUpdateRepository;
use App\Repository\DeviceResource\DeviceResourceRepository;
use App\Repository\Log\LogRepository;
use App\Repository\OsVersionSupport\OsVersionSupportRepository;
use App\Repository\ScheduledJob\ScheduledJobRepository;
use App\ScheduledJob\Service\ScheduledJobService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AppController
{
    public function __construct(
        private readonly DeviceRepository           $deviceRepository,
        private readonly DeviceUpdateRepository     $deviceUpdateRepository,
        private readonly ScheduledJobService        $scheduledJobService,
        private readonly DeviceResourceRepository   $deviceResourceRepository,
        private readonly ReleaseService             $releaseService,
        private readonly ScheduledJobRepository     $scheduledJobRepository,
        private readonly LogRepository              $logRepository,
        private readonly EndOfLifeClientService     $endOfLifeClientService,
        private readonly OsVersionSupportRepository $osVersionSupportRepository
    )
    {
    }

    #[Route('/', name: 'dashboard')]
    public function index(Request $request): Response
    {
        /** @var list<Device> $devices */
        $devices = $this->deviceRepository->findAll();

        [$eol, $eolExpired] = $this->getEolDevicesCount($devices);

        $this->releaseService->recheckApplicationRelease(Application::HOMEBASE);

        return $this->render('dashboard/dashboard.html.twig', [
            "scheduledJob" => $this->scheduledJobService->getScheduledJobByName(CommandType::DeviceSyncResource),
            "scheduledJobsCount" => $this->scheduledJobRepository->count(),
            "scheduledJobsFailed" => $this->scheduledJobRepository->count(["success" => false]),
            "scheduledJobsSucceeded" => $this->scheduledJobRepository->count(["success" => true]),
            "avgCpu" => $this->deviceResourceRepository->cpuAverage(),
            "deviceCount" => $this->deviceRepository->count(),
            "updateCount" => $this->deviceUpdateRepository->getUpdates()["total"],
            "securityCount" => $this->deviceUpdateRepository->getUpdates()["security"],
            "versions" => $this->releaseService->getReleaseInfos(),
            "logsCount" => $this->logRepository->count(),
            "logsSucceeded" => $this->logRepository->count(["level" => LevelType::Success->value]),
            "logsWarning" => $this->logRepository->count(["level" => LevelType::Warning->value]),
            "logsFailed" => $this->logRepository->count(["level" => LevelType::Error->value]),
            "updatingDevicesCount" => $this->deviceRepository->getUpdatingDevicesCount(),
            "eolExpiredDevicesCount" => $eolExpired,
            "eolDevicesCount" => $eol,
            "usedDistribution" => $this->osVersionSupportRepository->findDistinctOsIds(),
            "deviceWithLastestOsVersion" => $this->devicesWithLatestOsVersion($devices)
        ]);
    }

    /**
     * @param array<Device> $devices
     * @return int
     */
    private function devicesWithLatestOsVersion(array $devices): int
    {
        $statuses = $this->endOfLifeClientService->statusForDevices($devices);
        $latest = 0;
        foreach ($devices as $device) {
            $latest += $device->isLatestOsVersion($statuses);
        }
        return $latest;
    }

    /**
     * @param array<Device> $devices
     * @return int[]
     */
    private function getEolDevicesCount(array $devices): array
    {
        $statuses = $this->endOfLifeClientService->statusForDevices($devices);
        $eol = 0;
        $eolExpired = 0;

        foreach ($devices as $device) {
            /** @var DeviceStatus|null $status */
            $status = $statuses[$device->getName()];
            if (!$status) {
                continue;
            }

            if ($status->isEndOfLifeExpired()) {
                $eolExpired++;
                continue;
            }

            if ($status->willExpiredSoon()) {
                $eol++;
            }
        }
        return [$eol, $eolExpired];
    }
}
