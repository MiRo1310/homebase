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
use App\Repository\Device\DeviceRepository;
use App\Repository\DeviceResource\DeviceResourceByDeviceIdSpecification;
use App\Repository\DeviceResource\DeviceResourceRepository;
use App\Ssh\SshConnection;
use Doctrine\ORM\EntityManagerInterface;
use phpseclib4\Net\SSH2;
use Symfony\Component\Console\Output\OutputInterface;
use Webmozart\Assert\Assert;


class DeviceService
{
    public function __construct(
        private readonly SshConnection            $sshConnection,
        private readonly AptUpgradeParser         $aptUpgradeParser,
        private readonly ResourceUsageParser      $resourceUsageParser,
        private readonly DeviceRepository         $deviceRepository,
        private readonly EntityManagerInterface   $entityManager,
        private readonly DeviceResourceRepository $deviceResourceRepository,
        private readonly UpdateLogParser          $updateLogParser,
    )
    {
    }

    public function syncDeviceUpdates(OutputInterface $output, ?string $deviceName = null): bool
    {
        $devices = $this->deviceRepository->getDevices($deviceName);

        $output->writeln("Updating devices...");
        $output->writeln("Devices count: " . count($devices));

        if ($deviceName !== null && count($devices) === 0) {
            $output->writeln("No devices found.");
            return false;
        }

        $failed = 0;

        foreach ($devices as $device) {
            $package = $this->getDeviceUpdates($output, $device);
            if (!$package) {
                $failed++;
                continue;
            };

            $this->writeDeviceUpdates($device, $package);
        }
        if ($failed === 0) {
            return true;
        }

        $output->writeln("For " . $failed . " devices failed to get update Infos.");
        return false;
    }

    public function syncDeviceResourceUsage(OutputInterface $output, ?string $deviceName = null): bool
    {
        $devices = $this->deviceRepository->getDevices($deviceName);

        $output->writeln("Getting device status...");
        $output->writeln("Devices count: " . count($devices));

        if ($deviceName !== null && count($devices) === 0) {
            $output->writeln("No devices found.");
            return false;
        }

        $failed = $this->refreshDeviceResource($output, $devices);
        if ($failed === 0) {

            return true;
        }
        $output->writeln("For " . $failed . " devices failed to get resource infos.");
        return false;
    }

    /**
     * @param OutputInterface $output
     * @param array<Device> $devices
     * @return int
     */
    public function refreshDeviceResource(OutputInterface $output, array $devices): int
    {
        $failed = 0;
        foreach ($devices as $device) {
            $resource = $this->getDeviceResourceUsage($output, $device);
            if (!$resource) {
                $failed++;
                continue;
            };

            $this->writeResources($device, $resource);

        }
        return $failed;
    }

    public function refreshPackageLists(OutputInterface $output, ?string $deviceName = null): bool
    {
        $devices = $this->deviceRepository->getDevices($deviceName);

        $output->writeln("Getting device package lists...");
        $output->writeln("Devices count: " . count($devices));

        if ($deviceName !== null && count($devices) === 0) {
            $output->writeln("No devices found.");
            return false;
        }

        $failed = 0;

        foreach ($devices as $device) {
            if (!$this->refreshPackageListsForDevice($output, $device)) {
                $failed++;
                continue;
            };
        }
        if ($failed === 0) {

            return true;
        }
        $output->writeln("For " . $failed . " devices failed to refresh package list.");
        return false;
    }


    public function startDeviceInstall(Device $device): int|null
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
        } catch (\Exception $e) {

            return 1;
        } finally {
            $device->resetUpgradeStarted();
            $this->entityManager->flush();
        }
    }


    private function getDeviceUpdates(OutputInterface $output, Device $device): Packages|false
    {
        $host = $device->getHost();
        $port = $device->getPort();
        $user = $device->getUsername();

        $output->writeln("Connecting to host: " . $host . " with User: " . $user);
        $ssh = null;
        $packages = null;
        try {
            $ssh = $this->sshConnection->connection($host, $user, $port);

            $packages = $this->aptUpgradeParser->parseUpdateList($ssh->exec(AptCommand::SIMULATE_UPGRADE));
            $output->writeln("Device '" . $device->getName() . "' has " . $packages->getCount() . " Update(s)");
            $output->writeln("Device updates are synced.");
        } catch (\Throwable $exception) {
            $output->writeln("<error>Device '" . $device->getName() . "' failed: " . $exception->getMessage() . "</error>");
        } finally {
            $this->closeConnection($ssh, $output, $host);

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

    private function getDeviceResourceUsage(OutputInterface $output, Device $device): ResourceDto|false
    {
        $host = $device->getHost();
        $port = $device->getPort();
        $user = $device->getUsername();

        $output->writeln("Connecting to host: " . $host . " with User: " . $user);
        $ssh = null;
        $resource = null;
        try {
            $ssh = $this->sshConnection->connection($host, $user, $port);
            $resource = $this->resourceUsageParser->parseResourceList($ssh->exec(
                "cat /proc/meminfo; echo '====='; "                               // RAM + Swap in kB, danach Trenner
                . "df -P -B1 /; echo '====='; "                                             // Root-Dateisystem in Byte (-B1), POSIX-Format (-P), danach Trenner
                . "date +%s%N; grep usage_usec /sys/fs/cgroup/cpu.stat; sleep 1; "          // Zeit 1 (ns) + CPU-Zähler 1 (µs seit Start), 1 s warten
                . "date +%s%N; grep usage_usec /sys/fs/cgroup/cpu.stat; "                   // Zeit 2 (ns) + CPU-Zähler 2 → Differenz ergibt Auslastung
                . "nproc; cat /sys/fs/cgroup/cpu.max; echo '====='; "                       // Kernzahl + CPU-Kontingent ("max ..." = kein Limit → nproc gilt)
                . "cat /proc/uptime; echo '====='; "                                        // Uptime
                . "cat /etc/os-release"                                                     // OS-Release
            ));
            $output->writeln("Device resources for '" . $device->getName() . "' received successfully.");
        } catch (\Throwable $exception) {
            $output->writeln("<error>Device '" . $device->getName() . "' failed: " . $exception->getMessage() . "</error>");
        } finally {
            $this->closeConnection($ssh, $output, $host);

            return $resource ?? false;
        }
    }

    private function closeConnection(?SSH2 $ssh, OutputInterface $output, string $host): void
    {
        $ssh?->disconnect();
        $output->writeln("Connection closed for host: " . $host);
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

    public function refreshPackageListsForDevice(OutputInterface $output, Device $device): bool
    {
        $host = $device->getHost();
        $port = $device->getPort();
        $user = $device->getUsername();

        $output->writeln("Connecting to host: " . $host . " with User: " . $user);
        $ssh = null;
        $succeeded = false;
        try {
            $ssh = $this->sshConnection->connection($host, $user, $port);
            $ssh->setTimeout(AptCommand::REFRESH_PACKAGE_LISTS_TIMEOUT_SECONDS + 30);
            $exec = $ssh->exec(AptCommand::REFRESH_PACKAGE_LISTS);
            $succeeded = $ssh->getExitStatus() === 0;
            if ($succeeded) {
                $output->writeln("Refreshing device package list for '" . $device->getName() . "' was successfully.");
            } else {
                $output->writeln("Refreshing device package list for '" . $device->getName() . "'exits with status: " . $ssh->getExitStatus() . "***" . " Error: " . $exec);
            }
        } catch (\Throwable $exception) {
            $output->writeln("<error>Device '" . $device->getName() . "' failed: " . $exception->getMessage() . "</error>");
        } finally {
            $this->closeConnection($ssh, $output, $host);

            return $succeeded;
        }
    }
}
