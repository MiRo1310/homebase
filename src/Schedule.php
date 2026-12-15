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
        return (new SymfonySchedule())
            ->stateful($this->cache) // ensure missed tasks are executed
            ->processOnlyLastMissedRun(true) // ensure only last missed task is run
            ->add($this->schedule('0 1 * * *', ScheduledCommandType::DeviceSyncUpdate->value))
            ->add($this->schedule('*/20 * * * *', ScheduledCommandType::DeviceSyncResource->value))
            ->add($this->schedule('0 23 * * *', ScheduledCommandType::DeviceRefreshPackageList->value))
            ->add($this->schedule('0 * * * *', ScheduledCommandType::RefreshReleases->value))
            ->add($this->schedule('*/5 * * * *', ScheduledCommandType::CheckInstallFinished->value))
            ->add($this->schedule('0 2 * * *', ScheduledCommandType::RemoveExpiredLogs->value));
    }

    private function schedule(string $expression, string $command): RecurringMessage
    {
        return RecurringMessage::cron($expression, new RunCommandMessage($command));
    }
}

