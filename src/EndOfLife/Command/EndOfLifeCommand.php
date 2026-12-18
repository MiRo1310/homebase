<?php

namespace App\EndOfLife\Command;

use App\EndOfLife\Service\EndOfLifeClientService;
use App\ScheduledJob\Enum\CommandType;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

class EndOfLifeCommand
{

    public function __construct(
        private readonly EndOfLifeClientService $endOfLifeClientService
    )
    {
    }

    #[AsCommand(CommandType::EndOfLife->value, description: "Get end of life datetime for os")]
    public function getEndOfLife(OutputInterface            $output,
                                 #[Argument('OsId')] string $osId,): int
    {
        $this->endOfLifeClientService->updateEolByOsId($osId);
        return Command::SUCCESS;
    }

    #[AsCommand(CommandType::EndOfLifeForAllDevices->value, description: "Get end of life datetime for all registered devices")]
    public function getEndOfLifeForAllDevices(OutputInterface $output): int
    {
        $this->endOfLifeClientService->updateAllReleasesForDevices();
        return Command::SUCCESS;
    }
}
