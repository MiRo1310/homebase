<?php

namespace App\Release\Command;

use App\Release\Service\ReleaseService;
use App\ScheduledJob\Enum\ScheduledCommandType;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;


class ReleaseCommands
{
    public function __construct(
        private ReleaseService $releaseService
    )
    {
    }

    #[AsCommand(ScheduledCommandType::RefreshReleases->value, description: 'Sync update info for devices')]
    public function refreshReleases(
        OutputInterface $output,
    ): int
    {
        $output->writeln("Refreshing all releases");
        $success = $this->releaseService->refreshAllReleases();
        if ($success) {
            $output->writeln("Refreshing completed");
        }
        return $success ? Command::SUCCESS : Command::FAILURE;
    }

    #[AsCommand(ScheduledCommandType::ApplicationUpdate->value, description: 'Download and update application with new image')]
    public function applicationUpdate(
        OutputInterface                        $output,
        #[Argument('Application name')] string $applicationName,
    ): int
    {

        $output->writeln("Updating application");
        $success = $this->releaseService->updateApplication($applicationName);
        if ($success) {
            $output->writeln("Updating completed");
        }
        return $success ? Command::SUCCESS : Command::FAILURE;
    }


}
