<?php

namespace App\Tests\Log\Command;

use App\Entity\Log;
use App\Enum\ChannelType;
use App\Enum\LevelType;
use App\Log\Command\LogCommand;
use App\Repository\Log\LogRepository;
use App\Tests\Helper\KernelTestCase;

class CleanUpCommandTest extends KernelTestCase
{
    public function testCleanUpCommandOnlyDeletesExpiredLogs(): void
    {
        $log = new Log(LevelType::Success, ChannelType::Device, "Test");
        $log2 = new Log(LevelType::Success, ChannelType::Device, "Test");

        $this->persistAndFlush($log, false);
        $this->persistAndFlush($log2);

        $log->setCreatedAt(new \DateTimeImmutable()->modify("-" . (LogCommand::EXPIRED_IN_DAYS + 1) . "days"));
        $this->entityManger()->flush();

        $logRepository = $this->get(LogRepository::class);
        static::assertSame(2, $logRepository->count());

        $logRepository->removeExpiredLogs(LogCommand::EXPIRED_IN_DAYS);

        static::assertSame(1, $logRepository->count());
    }
}
