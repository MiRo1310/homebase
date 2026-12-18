<?php

namespace App;

use App\ScheduledJob\Enum\CommandType;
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
            ->add($this->schedule('0 1 * * *', CommandType::DeviceSyncUpdate->value))
            ->add($this->schedule('*/20 * * * *', CommandType::DeviceSyncResource->value))
            ->add($this->schedule('0 23 * * *', CommandType::DeviceRefreshPackageList->value))
            ->add($this->schedule('0 * * * *', CommandType::RefreshReleases->value))
            ->add($this->schedule('*/5 * * * *', CommandType::CheckInstallFinished->value))
            ->add($this->schedule('0 2 * * *', CommandType::RemoveExpiredLogs->value))
            ->add($this->schedule('0 5 * * *', CommandType::EndOfLifeForAllDevices->value));
    }

    private function schedule(string $expression, string $command): RecurringMessage
    {
        return RecurringMessage::cron($expression, new RunCommandMessage($command));
    }
}

