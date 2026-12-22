<?php

namespace App\Tests\Log\Service;

use App\Entity\Log;
use App\Enum\ChannelType;
use App\Enum\LevelType;
use App\Log\Service\LogService;
use App\Repository\Log\LogRepository;
use App\Tests\Helper\KernelTestCase;

class LogServiceTest extends KernelTestCase
{
    public function testCountsUpSameLogsInConfiguredTimeWindow(): void
    {
        $logRepository = $this->get(LogRepository::class);
        $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, "Test");
        $this->get(LogService::class)->add(LevelType::Error, ChannelType::Device, "Test");
        $this->get(LogService::class)->add(LevelType::Success, ChannelType::Schedule, "Test");
        $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, "OtherMessage");
        $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, "Test");

        $countBefore = $logRepository->count();

        $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, "Test");

        $countAfter = $logRepository->count();

        /** @var Log $logDB */
        $logDB = $logRepository->findOneBy(["message" => "Test", "level" => LevelType::Success, "channel" => ChannelType::Device], ["lastSeenAt" => "DESC"]);

        static::assertSame(3, $logDB->getCount());
        static::assertSame($countBefore, $countAfter);
    }
}
