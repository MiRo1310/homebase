<?php

namespace App\Tests\Log\Service;

use App\Entity\Log;
use App\Enum\ChannelType;
use App\Enum\LevelType;
use App\Log\Service\LogService;
use App\Repository\Log\LogRepository;
use App\Repository\Log\LogsByTimeWindowSpecification;
use App\Tests\Helper\KernelTestCase;

class LogServiceTest extends KernelTestCase
{
    private LogRepository $logRepository;

    protected function setUp(): void
    {
        $this->logRepository = $this->get(LogRepository::class);
    }

    public function testCountsUpSameLogsInConfiguredTimeWindow(): void
    {
        $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, "Test");
        $this->get(LogService::class)->add(LevelType::Error, ChannelType::Device, "Test");
        $this->get(LogService::class)->add(LevelType::Success, ChannelType::Schedule, "Test");
        $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, "OtherMessage");
        $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, "Test");

        $countBefore = $this->logRepository->count();

        $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, "Test");

        $countAfter = $this->logRepository->count();

        /** @var Log $logDB */
        $logDB = $this->logRepository->findOneBy(["message" => "Test", "level" => LevelType::Success, "channel" => ChannelType::Device], ["lastSeenAt" => "DESC"]);

        static::assertSame(3, $logDB->getCount());
        static::assertSame($countBefore, $countAfter);
    }

    /** Erstes Log per setLastSeenAt() auf - konfigurierte Minuten + 1 setzen, dann gleiches Log hinzufügen → 2 Einträge, beide count = 1 */
    public function testCreatesNewLogOutsideTimeWindow(): void
    {
        $log = $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, "Test");

        $log?->setLastSeenAt(new \DateTimeImmutable()->modify("-" . LogsByTimeWindowSpecification::TIME_WINDOW_MINUTES + 1 . "minutes"));
        $this->entityManger()->flush();

        $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, "Test");

        $logs = $this->logRepository->findAll();

        static::assertSame(2, count($logs));
        static::assertSame(1, $logs[0]->getCount());
        static::assertSame(1, $logs[1]->getCount());
    }

    /** Gleiche Nachricht, zwei verschiedene Geräte → 2 Einträge */
    public function testDoesNotCountUpLogsOfDifferentDevices(): void
    {
        $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, "Test");

        $this->get(LogService::class)->add(LevelType::Success, ChannelType::DeviceResource, "Test");

        $logs = $this->logRepository->findAll();

        static::assertSame(2, count($logs));
        static::assertSame(1, $logs[0]->getCount());
        static::assertSame(1, $logs[1]->getCount());
    }

    /** Erstes Log auf -10 Minuten setzen, dann gleiches Log hinzufügen → 1 Eintrag, lastSeenAt jünger als vorher, createdAt unverändert */
    public function testCountUpMovesLastSeenAt(): void
    {
        $log = $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, "Test");

        $log?->setLastSeenAt(new \DateTimeImmutable()->modify("-" . 10 . "minutes"));
        $this->entityManger()->flush();

        $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, "Test");

        $logs = $this->logRepository->findAll();

        static::assertSame(1, count($logs));
        static::assertSame(2, $logs[0]->getCount());
    }

    /** Gleiche Nachricht, unterschiedlicher Kontext (z. B. andere Messwerte), keine Exception → 1 Eintrag, count = 2 */
    public function testCountsUpLogsWithDifferentContext(): void
    {
        $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, "Test", null, ["test" => 123]);

        $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, "Test", null, ["message" => 123]);

        $logs = $this->logRepository->findAll();

        static::assertSame(1, count($logs));
        static::assertSame(2, $logs[0]->getCount());
    }

    /** Zwei Logs mit Exception vom selben Ort (gleiche Klasse, gleiche Zeile) → 1 Eintrag, count = 2 */
    public function testCountsUpLogsWithExceptionFromSamePlace(): void
    {
        $exception = new \Exception("TestException", 1);

        $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, "Test", null, ["test" => 123], $exception);

        $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, "Test", null, ["message" => 123], $exception);

        $logs = $this->logRepository->findAll();

        static::assertSame(1, count($logs));
        static::assertSame(2, $logs[0]->getCount());
    }

    /** Gleiche Nachricht, Exceptions von verschiedenen Orten → 2 Einträge */
    public function testDoesNotCountUpLogsWithExceptionsFromDifferentPlaces(): void
    {
        $exception = new \Exception("TestException", 1);
        $exception2 = new \Exception("TestException2", 1);

        $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, "Test", null, ["test" => 123], $exception);

        $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, "Test", null, ["message" => 123], $exception2);

        $logs = $this->logRepository->findAll();

        static::assertSame(2, count($logs));
        static::assertSame(1, $logs[0]->getCount());
        static::assertSame(1, $logs[1]->getCount());
    }

    /** Gleiche Nachricht, einmal mit und einmal ohne Exception → 2 Einträge */
    public function testDoesNotCountUpLogWithAndWithoutException(): void
    {
        $exception = new \Exception("TestException", 1);

        $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, "Test", null, ["test" => 123], $exception);

        $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, "Test", null, ["message" => 123]);

        $logs = $this->logRepository->findAll();

        static::assertSame(2, count($logs));
        static::assertSame(1, $logs[0]->getCount());
        static::assertSame(1, $logs[1]->getCount());
    }

    /** Nachricht mit genau 250 Zeichen → kein messageLong im Kontext; mit 251 Zeichen → messageLong enthält den vollen Text */
    public function testStoresMessageLongOnlyAbove250Characters(): void
    {
        $log1 = $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, str_repeat("_", 250), null, ["message" => 123]);
        $log2 = $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, str_repeat("_", 251), null, ["message" => 123]);
        static::assertNull($log1?->getContext()["messageLong"] ?? null);
        static::assertNotNull($log2?->getContext()["messageLong"] ?? null);
    }

    /** 249 × "a" + "ä" + weiterer Text → wird gespeichert, message ist gültiges UTF-8 (mb_check_encoding), messageLong enthält den vollen Text */
    public function testShortensLongMessageWithMultibyteCharacters(): void
    {
        $section = "a_ä_ö_ü_testtext";
        $log = $this->get(LogService::class)->add(LevelType::Success, ChannelType::Device, str_repeat($section, 249), null, ["message" => 123]);

        static::assertNotNull($log);
        static::assertTrue(mb_check_encoding($log->getMessage(), 'UTF-8'));
        static::assertSame(250, mb_strlen($log->getMessage()));
        static::assertNotNull($log->getContext()["messageLong"] ?? null);

        static::assertSame(250, count(explode($section, $log->getContext()["messageLong"])));
    }
}
