<?php

namespace App\Log\Command;

use App\Repository\Log\LogRepository;
use App\ScheduledJob\Enum\ScheduledCommandType;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

class LogCommand
{
    public function __construct(
        private readonly LogRepository $logRepository
    )
    {
    }

    const int EXPIRED_IN_DAYS = 30;

    #[AsCommand(ScheduledCommandType::RemoveExpiredLogs->value, description: "Removes expired logs")]
    public function removeExpiredLogs(OutputInterface $output): int
    {
        $count = $this->logRepository->removeExpiredLogs(self::EXPIRED_IN_DAYS);

        $output->writeln(sprintf('%d Logs gelöscht', $count));
        return Command::SUCCESS;
    }
}
