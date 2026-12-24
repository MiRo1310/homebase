<?php

namespace App\Device\Command;

use App\Device\Service\DeviceService;
use App\Entity\Device;
use App\Enum\CommandType;
use App\Repository\Device\DeviceByDeviceNameSpecification;
use App\Repository\Device\DeviceInUpdateProcessSpecification;
use App\Repository\Device\DeviceRepository;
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

    #[AsCommand(CommandType::DeviceSyncUpdate->value, description: 'Sync update info for devices')]
    public function syncDeviceUpdates(
        OutputInterface                    $output,
        #[Argument('Device name')] ?string $deviceName = null,
    ): int
    {
        return $this->runCommandForDevices($output, $deviceName, "Updating devices...", $this->deviceService->syncAvailableUpdates(...));
    }

    #[AsCommand(CommandType::DeviceSyncResource->value, description: 'Sync device status values')]
    public function syncResourceUsage(
        OutputInterface                    $output,
        #[Argument('Device name')] ?string $deviceName = null,
    ): int
    {
        return $this->runCommandForDevices($output, $deviceName, "Getting device status...", $this->deviceService->syncDeviceResourceUsage(...));
    }

    #[AsCommand(CommandType::DeviceRefreshPackageList->value, description: 'Refresh package lists for devices')]
    public function refreshPackageLists(
        OutputInterface                    $output,
        #[Argument('Device name')] ?string $deviceName = null,
    ): int
    {
        return $this->runCommandForDevices($output, $deviceName, "Getting device package lists...", $this->deviceService->refreshPackageLists(...));
    }

    #[AsCommand(CommandType::InstallDevicePackages->value, description: 'Installs the device packages')]
    public function installPackages(
        OutputInterface                   $output,
        #[Argument('Device name')] string $deviceName,
    ): int
    {
        $device = $this->deviceRepository->findOneBySpecification(new DeviceByDeviceNameSpecification($deviceName));
        $output->writeln("Starting update...");

        if (!$device) {
            $output->writeln("No devices found.");
            return Command::FAILURE;
        }
        if ($this->isDeviceInactive($output, $device)) {
            return Command::FAILURE;
        }
        $output->writeln("Device found");

        $success = $this->deviceService->upgradeDevice($device) === 0;

        return $success ? Command::SUCCESS : Command::FAILURE;
    }

    #[AsCommand(CommandType::CheckInstallFinished->value, description: 'Checks if installation has finished')]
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
            if ($this->isDeviceInactive($output, $device)) {
                continue;
            }

            $exitStatus = $this->deviceService->checkDeviceUpdateFinished($device);
            if ($exitStatus !== 0) {
                $failure = true;
            }
        }

        return $failure ? Command::FAILURE : Command::SUCCESS;
    }

    private function runCommandForDevices(OutputInterface $output, ?string $deviceName, string $action, \Closure $closure): int
    {
        $devices = $this->deviceRepository->getDevices($deviceName);
        $output->writeln($action);
        $output->writeln("Devices count: " . count($devices));

        if ($deviceName !== null && count($devices) === 0) {
            $output->writeln("No devices found.");
            return Command::FAILURE;
        }

        $failed = 0;
        /** @var string[] $failedDevices */
        $failedDevices = [];
        foreach ($devices as $device) {
            if ($this->isDeviceInactive($output, $device)) {
                continue;
            }

            $success = $closure($device);
            if (!$success) {
                $failedDevices[] = $device->getName();
                $failed++;
            }
        }
        $success = $failed === 0;

        $output->writeln(
            $success
                ? "All done successfully"
                : "Action for " . $failed . " devices failed. DeviceNames: [" . implode(",", $failedDevices) . "]"
        );
        return $success ? Command::SUCCESS : Command::FAILURE;
    }

    private function isDeviceInactive(OutputInterface $output, Device $device): bool
    {
        if ($device->isActive() === false) {
            $output->writeln("Device is not active: " . $device->getName());
            return true;
        }
        return false;
    }
}
