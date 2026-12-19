<?php

namespace App;

use App\ScheduledJob\Enum\ScheduledCommandType;
use Symfony\Component\Console\Messenger\RunCommandMessage;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule as SymfonySchedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Symfony\Contracts\Cache\CacheInterface;

#[AsSchedule]
class Schedule implements ScheduleProviderInterface
{
    public function __construct(
        private CacheInterface $cache,
    )
    {
    }

    public function getSchedule(): SymfonySchedule
    {
        $schedule = (new SymfonySchedule())
            ->stateful($this->cache) // ensure missed tasks are executed
            ->processOnlyLastMissedRun(true); // ensure only last missed task is run

        foreach (ScheduledCommandType::cases() as $command) {
            $schedule->add($this->schedule($command->getExpression(), $command->value));
        }

        return $schedule;
    }

    private function schedule(string $expression, string $command): RecurringMessage
    {
        return RecurringMessage::cron($expression, new RunCommandMessage($command));
    }
}

