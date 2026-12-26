<?php

namespace App\Release\Command;

use App\AppCommand;
use App\Enum\CommandType;
use App\Release\Service\ReleaseService;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Output\OutputInterface;


class ReleaseCommands extends AppCommand
{
    public function __construct(
        private readonly ReleaseService $releaseService
    )
    {
    }

    #[AsCommand(CommandType::RefreshApplicationReleases->value, description: 'Sync update info for applications')]
    public function refreshReleases(
        OutputInterface $output,
    ): int
    {
        $output->writeln("Refreshing all releases");
        return $this->finish($this->releaseService->refreshAllReleases(), $output, "Refreshing completed");
    }

    #[AsCommand(CommandType::RefreshUpdateStartedApplicationReleases->value, description: 'Sync update info for update started application')]
    public function refreshUpdateStartedReleases(
        OutputInterface $output,
    ): int
    {
        $output->writeln("Refreshing all releases with updateStarted");
        return $this->finish($this->releaseService->recheckAllApplicationReleasesWithUpdateStartedAt(), $output, "Refreshing completed");
    }

    #[AsCommand(CommandType::ApplicationUpdate->value, description: 'Download and update application with new image')]
    public function applicationUpdate(
        OutputInterface                        $output,
        #[Argument('Application name')] string $applicationName,
    ): int
    {
        $output->writeln("Updating application");
        return $this->finish($this->releaseService->updateApplication($applicationName) === 0, $output, "Updating completed");
    }
}
