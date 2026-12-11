<?php

namespace App\Device\Service;

use App\Device\Apt\AptCommand;
use App\Device\Apt\AptUpgradeParser;
use App\Device\Dto\Packages;
use App\Device\Dto\RessourceDto;
use App\Device\Ressource\RessourceUsageParser;
use App\Entity\Device;
use App\Entity\Ressource;
use App\Repository\Device\DeviceByDeviceNameSpecification;
use App\Repository\Device\DeviceRepository;
use App\Repository\Ressource\RessourceByDeviceIdSpecification;
use App\Repository\Ressource\RessourceRepository;
use App\Ssh\SshConnection;
use Doctrine\ORM\EntityManagerInterface;
use phpseclib4\Net\SSH2;
use Symfony\Component\Console\Output\OutputInterface;


class DeviceService
{
    public function __construct(
        private readonly SshConnection          $sshConnection,
        private readonly AptUpgradeParser       $aptUpgradeParser,
        private readonly RessourceUsageParser   $ressourceUsageParser,
        private readonly DeviceRepository       $deviceRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly RessourceRepository    $ressourceRepository
    )
    {
    }

    public function syncDeviceUpdates(OutputInterface $output, ?string $deviceName = null): bool
    {
        $result = $this->getDevices($deviceName);

        $output->writeln("Updating devices...");
        $output->writeln("Devices count: " . count($result));

        if ($deviceName !== null && count($result) === 0) {
            $output->writeln("No devices found.");
            return false;
        }

        $failed = 0;

        foreach ($result as $device) {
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

    public function syncDeviceRessourceUsage(OutputInterface $output, ?string $deviceName = null): bool
    {
        $devices = $this->getDevices($deviceName);

        $output->writeln("Getting device status...");
        $output->writeln("Devices count: " . count($devices));

        if ($deviceName !== null && count($devices) === 0) {
            $output->writeln("No devices found.");
            return false;
        }

        $failed = $this->refreshDeviceRessource($output, $devices);
        if ($failed === 0) {

            return true;
        }
        $output->writeln("For " . $failed . " devices failed to get ressource infos.");
        return false;
    }

    /**
     * @param OutputInterface $output
     * @param array<Device> $devices
     * @return int
     */
    public function refreshDeviceRessource(OutputInterface $output, array $devices): int
    {
        $failed = 0;
        foreach ($devices as $device) {
            $ressource = $this->getDeviceRessourceUsage($output, $device);
            if (!$ressource) {
                $failed++;
                continue;
            };

            $this->writeResources($device, $ressource);

        }
        return $failed;
    }

    public function refreshPackageLists(OutputInterface $output, ?string $deviceName = null): bool
    {
        $devices = $this->getDevices($deviceName);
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

    private function getDeviceRessourceUsage(OutputInterface $output, Device $device): RessourceDto|false
    {
        $host = $device->getHost();
        $port = $device->getPort();
        $user = $device->getUsername();

        $output->writeln("Connecting to host: " . $host . " with User: " . $user);
        $ssh = null;
        $ressource = null;
        try {
            $ssh = $this->sshConnection->connection($host, $user, $port);
            $ressource = $this->ressourceUsageParser->parseRessourceList($ssh->exec(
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

            return $ressource ?? false;
        }
    }

    private function closeConnection(?SSH2 $ssh, OutputInterface $output, string $host): void
    {
        $ssh?->disconnect();
        $output->writeln("Connection closed for host: " . $host);
    }

    /**
     * @param string|null $deviceName
     * @return list<Device>
     */
    public function getDevices(?string $deviceName): array
    {
        if ($deviceName) {
            /** @var Device|null $device */
            $device = $this->deviceRepository->findOneBySpecification(new DeviceByDeviceNameSpecification($deviceName));

            return $device ? [$device] : [];
        }

        return $this->deviceRepository->findAll();
    }

    private function writeDeviceUpdates(Device $device, Packages $packages): void
    {
        $device->getUpdates()->clear();

        foreach ($packages->mapToDeviceUpdate($device) as $deviceUpdate) {
            $device->getUpdates()->add($deviceUpdate);
        }

        $this->entityManager->flush();
    }

    private function writeResources(Device $device, RessourceDto $ressource): void
    {
        $deviceId = $device->getId();

        assert($deviceId !== null);

        /** @var Ressource $entity */
        $entity = $this->ressourceRepository->findOneBySpecification(new RessourceByDeviceIdSpecification($deviceId)) ?? new Ressource($device);

        $entity->setUptimeSeconds($ressource->uptimeSeconds);

        $entity->setOsName($ressource->osRelease->name);
        $entity->setOsPrettyName($ressource->osRelease->prettyName);
        $entity->setOsVersion($ressource->osRelease->version);
        $entity->setOsVersionCodenName($ressource->osRelease->versionCodeName);

        $entity->setCores($ressource->cpuUsage->cores);
        $entity->setCpuUsagePercent($ressource->cpuUsage->getUsagePercent());

        $entity->setDiskAvailable($ressource->diskUsage->available);
        $entity->setDiskCapacity($ressource->diskUsage->capacity);
        $entity->setDiskUsed($ressource->diskUsage->used);
        $entity->setFilesystem($ressource->diskUsage->filesystem);
        $entity->setMountedOn($ressource->diskUsage->mountedOn);
        $entity->setOneBlocks($ressource->diskUsage->oneBlocks);

        $entity->setSwapTotal($ressource->memory->swapTotal);
        $entity->setSwapFree($ressource->memory->swapFree);
        $entity->setMemAvailable($ressource->memory->memAvailable);
        $entity->setMemTotal($ressource->memory->memTotal);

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
