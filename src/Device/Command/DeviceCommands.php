<?php

namespace App\Device\Command;

use App\Device\Service\DeviceService;
use App\ScheduledJob\Enum\ScheduledCommandType;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;


class DeviceCommands
{
    public function __construct(
        private DeviceService $deviceService,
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
}
