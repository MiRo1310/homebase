<?php

namespace App\Device\Service;

use App\Device\Apt\AptCommand;
use App\Device\Apt\AptUpgradeParser;
use App\Device\Dto\Packages;
use App\Device\Dto\ResourceDto;
use App\Device\Enum\UpgradeStatus;
use App\Device\Parser\UpdateLogParser;
use App\Device\Resource\ResourceUsageParser;
use App\Entity\Device;
use App\Entity\DeviceResource;
use App\Enum\ChannelType;
use App\Enum\LevelType;
use App\Log\Service\LogService;
use App\Repository\DeviceResource\DeviceResourceByDeviceIdSpecification;
use App\Repository\DeviceResource\DeviceResourceRepository;
use App\Ssh\SshConnection;
use Doctrine\ORM\EntityManagerInterface;
use Webmozart\Assert\Assert;


readonly class DeviceService
{
    public const string NO_NODE_VERSION = "no node version";

    public function __construct(
        private SshConnection            $sshConnection,
        private AptUpgradeParser         $aptUpgradeParser,
        private ResourceUsageParser      $resourceUsageParser,
        private EntityManagerInterface   $entityManager,
        private DeviceResourceRepository $deviceResourceRepository,
        private UpdateLogParser          $updateLogParser,
        private LogService               $logService
    )
    {
    }

    public function syncAvailableUpdates(Device $device): bool
    {
        $package = $this->getDeviceUpdates($device);
        if (!$package) {
            return false;
        };

        $this->writeDeviceUpdates($device, $package);

        return true;
    }

    public function refreshAndSyncAvailableUpdates(Device $device): bool
    {
        return array_all([$this->refreshPackageLists($device), $this->syncAvailableUpdates($device)], fn(bool $ok) => $ok);
    }

    /**
     * @param Device $device
     * @return bool
     */
    public function syncDeviceResourceUsage(Device $device): bool
    {
        if ($device->isActive() === false) {
            return true;
        }

        $resource = $this->getDeviceResourceUsage($device);
        if (!$resource) {
            return false;
        };

        $this->writeResources($device, $resource);

        return true;
    }


    public function upgradeDevice(Device $device): int|null
    {
        if ($device->getUpgradeStartedAt() !== null) {
            return 1;
        }

        $exitStatus = 1;
        try {
            $connection = $this->sshConnection->connection($device->getHost(), $device->getUsername(), $device->getPort());
            $connection->exec(AptCommand::UPGRADE_DETACHED);
            $exitStatus = $connection->getExitStatus();

            $device->upgradeStarted();
            $this->entityManager->flush();

        } catch (\Throwable $exception) {
            $this->logService->add(LevelType::Error, ChannelType::DeviceUpgrade, $exception->getMessage(), $device, null, $exception);
        } finally {
            return $exitStatus;
        }
    }

    public function checkDeviceUpdateFinished(Device $device): int|null
    {
        try {
            $connection = $this->sshConnection->connection($device->getHost(), $device->getUsername(), $device->getPort());
            $log = $connection->exec(AptCommand::GET_UPGRADE_LOG);

            $status = $this->updateLogParser->getUpdateLogMessage($log);

            if ($connection->getExitStatus() !== 0) {
                return $this->resetUpgradeStarted($device, 1);
            }

            return match ($status) {
                UpgradeStatus::Running => $this->handleRunningStatus($device),
                UpgradeStatus::Succeeded => $this->resetUpgradeStarted($device),
                UpgradeStatus::Failed,
                UpgradeStatus::LogMissing => $this->resetUpgradeStarted($device, 1),
            };
        } catch (\Exception $e) {
            $this->logService->add(LevelType::Error, ChannelType::DeviceUpdateFinished, $e->getMessage(), $device, null, $e);
            return $this->handleRunningStatus($device);
        }
    }

    private function handleRunningStatus(Device $device): int
    {
        $upgradeStartedAt = $device->getUpgradeStartedAt();

        Assert::notNull($upgradeStartedAt);

        $deadline = $upgradeStartedAt->modify('+' . (AptCommand::UPGRADE_TIMEOUT_SECONDS + 300) . 'seconds');
        if ($deadline < new \DateTimeImmutable()) {
            return $this->resetUpgradeStarted($device, 1);
        }
        return 0;
    }

    private function resetUpgradeStarted(Device $device, int $status = 0): int
    {
        try {
            $this->syncUpdatesForDevice($device);


            return $status;
        } catch (\Exception $exception) {
            $this->logService->add(LevelType::Error, ChannelType::DeviceResetUpgradeStarted, $exception->getMessage(), $device, null, $exception);
            return 1;
        } finally {
            $device->resetUpgradeStarted();
            $this->entityManager->flush();
        }
    }


    private function getDeviceUpdates(Device $device): Packages|false
    {
        $host = $device->getHost();
        $port = $device->getPort();
        $user = $device->getUsername();

        $ssh = null;
        $packages = null;
        try {
            $ssh = $this->sshConnection->connection($host, $user, $port);

            $packages = $this->aptUpgradeParser->parseUpdateList($ssh->exec(AptCommand::SIMULATE_UPGRADE));
            $this->logService->add(LevelType::Success, ChannelType::Device, "Device: '" . $device->getName() . "' has " . $packages->getCount() . " Update(s)", $device);
        } catch (\Throwable $exception) {
            $this->logService->add(LevelType::Error, ChannelType::DeviceUpdates, $exception->getMessage(), $device, null, $exception);
        } finally {
            $ssh?->disconnect();

            return $packages ?? false;
        }
    }

    private function syncUpdatesForDevice(Device $device): void
    {
        $host = $device->getHost();
        $port = $device->getPort();
        $user = $device->getUsername();
        $ssh = $this->sshConnection->connection($host, $user, $port);
        $packages = $this->aptUpgradeParser->parseUpdateList($ssh->exec(AptCommand::SIMULATE_UPGRADE));
        $this->writeDeviceUpdates($device, $packages);
    }

    private function getDeviceResourceUsage(Device $device): ResourceDto|false
    {
        $ssh = null;
        $resource = null;
        try {
            $ssh = $this->sshConnection->connectToDevice($device);
            $resource = $this->resourceUsageParser->parseResourceList($ssh->exec(
                "cat /proc/meminfo; echo '====='; "                                                       // RAM + Swap in kB, danach Trenner
                . "df -P -B1 /; echo '====='; "                                                                     // Root-Dateisystem in Byte (-B1), POSIX-Format (-P), danach Trenner
                . "date +%s%N; grep usage_usec /sys/fs/cgroup/cpu.stat; sleep 1; "                                  // Zeit 1 (ns) + CPU-Zähler 1 (µs seit Start), 1 s warten
                . "date +%s%N; grep usage_usec /sys/fs/cgroup/cpu.stat; "                                           // Zeit 2 (ns) + CPU-Zähler 2 → Differenz ergibt Auslastung
                . "nproc; cat /sys/fs/cgroup/cpu.max 2>/dev/null || echo 'max 100000'; echo '====='; "              // Kernzahl + CPU-Kontingent ("max ..." = kein Limit → nproc gilt)
                . "cat /proc/uptime; echo '====='; "                                                                // Uptime
                . "cat /etc/os-release; echo '====='; "                                                             // OS-Release
                . "node -v 2>/dev/null || echo '" . self::NO_NODE_VERSION . "'"                                     // Node version
            ));
        } catch (\Throwable $exception) {
            $this->logService->add(LevelType::Error, ChannelType::DeviceResource, $exception->getMessage(), $device, null, $exception);
        } finally {
            $ssh?->disconnect();

            return $resource ?? false;
        }
    }

    private function writeDeviceUpdates(Device $device, Packages $packages): void
    {
        $device->getUpdates()->clear();

        foreach ($packages->mapToDeviceUpdate($device) as $deviceUpdate) {
            $device->getUpdates()->add($deviceUpdate);
        }

        $this->entityManager->flush();
    }

    private function writeResources(Device $device, ResourceDto $resource): void
    {
        $deviceId = $device->getId();

        assert($deviceId !== null);

        /** @var DeviceResource $entity */
        $entity = $this->deviceResourceRepository->findOneBySpecification(new DeviceResourceByDeviceIdSpecification($deviceId)) ?? new DeviceResource($device);

        $entity->setUptimeSeconds($resource->uptimeSeconds);

        $entity->setOsName($resource->osRelease->name);
        $entity->setOsPrettyName($resource->osRelease->prettyName);
        $entity->setOsVersion($resource->osRelease->version);
        $entity->setOsVersionCodenName($resource->osRelease->versionCodeName);
        $entity->setOsVersionId($resource->osRelease->versionId);
        $entity->setOsId($resource->osRelease->id);
        $entity->setNodeVersion($resource->nodeVersion);

        $entity->setCores($resource->cpuUsage->cores);
        $entity->setCpuUsagePercent($resource->cpuUsage->getUsagePercent());

        $entity->setDiskAvailable($resource->diskUsage->available);
        $entity->setDiskCapacity($resource->diskUsage->capacity);
        $entity->setDiskUsed($resource->diskUsage->used);
        $entity->setFilesystem($resource->diskUsage->filesystem);
        $entity->setMountedOn($resource->diskUsage->mountedOn);
        $entity->setOneBlocks($resource->diskUsage->oneBlocks);

        $entity->setSwapTotal($resource->memory->swapTotal);
        $entity->setSwapFree($resource->memory->swapFree);
        $entity->setMemAvailable($resource->memory->memAvailable);
        $entity->setMemTotal($resource->memory->memTotal);

        $this->entityManager->persist($entity);
        $this->entityManager->flush();
    }

    public function refreshPackageLists(Device $device): bool
    {
        $ssh = null;
        $succeeded = false;
        try {
            $ssh = $this->sshConnection->connectToDevice($device);
            $ssh->setTimeout(AptCommand::REFRESH_PACKAGE_LISTS_TIMEOUT_SECONDS + 30);
            $exec = $ssh->exec(AptCommand::REFRESH_PACKAGE_LISTS);
            $succeeded = $ssh->getExitStatus() === 0;

            if (!$succeeded) {
                $this->logService->add(LevelType::Error, ChannelType::Device, "Refreshing device package list for '" . $device->getName() . "'exits with status: " . $ssh->getExitStatus() . "***" . " Error: " . $exec, $device);
            }
        } catch (\Throwable $exception) {

            $this->logService->add(LevelType::Error, ChannelType::DevicePackageList, $exception->getMessage(), $device, null, $exception);
        } finally {
            $ssh?->disconnect();

            return $succeeded;
        }
    }

    public static function getSshConnectionLink(Device $device): string
    {
        return "ssh -p " . $device->getPort() . " " . $device->getUsername() . "@" . $device->getHost();
    }

}
