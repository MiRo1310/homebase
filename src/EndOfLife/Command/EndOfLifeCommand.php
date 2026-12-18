<?php

namespace App\EndOfLife\Command;

use App\EndOfLife\Service\EndOfLifeClientService;
use App\ScheduledJob\Enum\CommandType;
use Symfony\Component\Console\Attribute\AsCommand;

class EndOfLifeCommand
{

    public function __construct(
        private readonly EndOfLifeClientService $endOfLifeClientService
    )
    {
    }

    #[AsCommand(CommandType::EndOfLife->value, description: "Get end of life datetime for os")]
    public function getEndOfLife(): void
    {
        $this->endOfLifeClientService->getEolDate("ubuntu", "");
    }
}
