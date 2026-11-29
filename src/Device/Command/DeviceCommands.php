<?php

namespace App\Device\Command;

use App\Device\Service\DeviceService;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('app:device')]
class DeviceCommands
{
    public function __construct(
        private DeviceService $deviceService,
    )
    {
    }

    #[AsCommand('sync-updates', description: 'Sync update info for devices')]
    public function syncUpdateInfos(
        OutputInterface                    $output,
        #[Argument('Device name')] ?string $deviceName = null,
    ): int
    {
        $success = $this->deviceService->syncDeviceUpdates($output, $deviceName);

        return $success ? Command::SUCCESS : Command::FAILURE;
    }

    #[AsCommand('sync-ressource', description: 'Sync device status values')]
    public function syncRessourceUsage(
        OutputInterface                    $output,
        #[Argument('Device name')] ?string $deviceName = null,
    ): int
    {
        $success = $this->deviceService->syncDeviceRessourceUsage($output, $deviceName);

        return $success ? Command::SUCCESS : Command::FAILURE;
    }

    #[AsCommand('refresh-package-lists', description: 'Refresh package lists for devices')]
    public function refreshPackageLists(
        OutputInterface                    $output,
        #[Argument('Device name')] ?string $deviceName = null,
    ): int
    {
        $success = $this->deviceService->refreshPackageLists($output, $deviceName);

        return $success ? Command::SUCCESS : Command::FAILURE;
    }
}
