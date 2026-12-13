<?php

namespace App\Release\Command;

use App\Release\Service\ReleaseCheckerService;
use App\ScheduledJob\Enum\ScheduledCommandType;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;


class ReleaseCommands
{
    public function __construct(
        private ReleaseCheckerService $checkerService
    )
    {
    }

    #[AsCommand(ScheduledCommandType::RefreshReleases->value, description: 'Sync update info for devices')]
    public function refreshReleases(
        OutputInterface $output,
    ): int
    {
        $output->writeln("Refreshing all releases");
        $success = $this->checkerService->refreshAllReleases();
        if ($success) {
            $output->writeln("Refreshing completed");
        }
        return $success ? Command::SUCCESS : Command::FAILURE;
    }
}
