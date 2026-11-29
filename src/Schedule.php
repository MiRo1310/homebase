<?php

namespace App;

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
        return (new SymfonySchedule())
            ->stateful($this->cache) // ensure missed tasks are executed
            ->processOnlyLastMissedRun(true) // ensure only last missed task is run
            ->add($this->schedule('0 1 * * *', 'app:device:sync-updates'))
            ->add($this->schedule('*/20 * * * *', 'app:device:sync-ressource'))
            ->add($this->schedule('0 23 * * *', 'app:device:refresh-package-lists'));
    }

    private function schedule(string $expression, string $command): RecurringMessage
    {
        return RecurringMessage::cron($expression, new RunCommandMessage($command));
    }
}

