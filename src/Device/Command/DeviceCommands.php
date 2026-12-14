<?php

namespace App\Device\Command;

use App\Device\Service\DeviceService;
use App\Entity\Device;
use App\Repository\Device\DeviceInUpdateProcessSpecification;
use App\Repository\Device\DeviceRepository;
use App\ScheduledJob\Enum\ScheduledCommandType;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;


readonly class DeviceCommands
{
    public function __construct(
        private DeviceService    $deviceService,
        private DeviceRepository $deviceRepository
    )
    {
    }

    #[AsCommand(ScheduledCommandType::DeviceSyncUpdate->value, description: 'Sync update info for devices')]
    public function syncUpdateInfos(
        OutputInterface                    $output,
        #[Argument('Device name')] ?string $deviceName = null,
    ): int
    {
        $success = $this->deviceService->syncDeviceUpdates($output, $deviceName);

        return $success ? Command::SUCCESS : Command::FAILURE;
    }

    #[AsCommand(ScheduledCommandType::DeviceSyncResource->value, description: 'Sync device status values')]
    public function syncResourceUsage(
        OutputInterface                    $output,
        #[Argument('Device name')] ?string $deviceName = null,
    ): int
    {
        $success = $this->deviceService->syncDeviceResourceUsage($output, $deviceName);

        return $success ? Command::SUCCESS : Command::FAILURE;
    }

    #[AsCommand(ScheduledCommandType::DeviceRefreshPackageList->value, description: 'Refresh package lists for devices')]
    public function refreshPackageLists(
        OutputInterface                    $output,
        #[Argument('Device name')] ?string $deviceName = null,
    ): int
    {
        $success = $this->deviceService->refreshPackageLists($output, $deviceName);

        return $success ? Command::SUCCESS : Command::FAILURE;
    }

    #[AsCommand(ScheduledCommandType::InstallDevicePackages->value, description: 'Installs the device packages')]
    public function installPackages(
        OutputInterface                   $output,
        #[Argument('Device name')] string $deviceName,
    ): int
    {
        $devices = $this->deviceRepository->getDevices($deviceName);
        $output->writeln("Starting update...");

        if (count($devices) === 0) {
            $output->writeln("No devices found.");
            return Command::FAILURE;
        }
        $output->writeln("Device found");

        $success = $this->deviceService->startDeviceInstall($devices[0]) === 0;

        return $success ? Command::SUCCESS : Command::FAILURE;
    }

    #[AsCommand(ScheduledCommandType::CheckInstallFinished->value, description: 'Checks if installation has finished')]
    public function watch(
        OutputInterface $output,
    ): int
    {
        $output->writeln("Searching updating devices...");
        /** @var Device[] $devices */
        $devices = $this->deviceRepository->findBySpecification(new DeviceInUpdateProcessSpecification());

        if (count($devices) === 0) {
            $output->writeln("No devices found.");
            return Command::SUCCESS;
        }

        $output->writeln("Device found");
        $failure = false;
        foreach ($devices as $device) {
            $exitStatus = $this->deviceService->checkDeviceUpdateFinished($device);
            if ($exitStatus !== 0) {
                $failure = true;
            }
        }

        return $failure ? Command::FAILURE : Command::SUCCESS;
    }
}
