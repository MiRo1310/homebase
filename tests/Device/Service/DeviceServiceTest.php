<?php

namespace App\Tests\Device\Service;

use App\Device\Apt\AptCommand;
use App\Device\Apt\AptUpgradeParser;
use App\Device\Parser\UpdateLogParser;
use App\Device\Resource\ResourceUsageParser;
use App\Device\Service\DeviceService;
use App\Entity\Device;
use App\Log\Service\LogService;
use App\Repository\Device\DeviceByDeviceNameSpecification;
use App\Repository\Device\DeviceRepository;
use App\Repository\DeviceResource\DeviceResourceRepository;
use App\Repository\Log\LogRepository;
use App\Ssh\SshConnection;
use App\Tests\Helper\KernelTestCase;
use Doctrine\ORM\EntityManager;
use phpseclib4\Net\SSH2;
use PHPUnit\Framework\MockObject\Stub;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

class DeviceServiceTest extends KernelTestCase
{
    private SshConnection&Stub $sshConnection;
    private DeviceRepository&Stub $deviceRepository;
    private BufferedOutput $output;
    private DeviceService $service;
    private DeviceResourceRepository&Stub $deviceResourceRepository;
    private EntityManager&Stub $entityManager;

    private UpdateLogParser $updateLogParser;

    private LogService $logService;
    private LogRepository $logRepository;

    private LoggerInterface $logger;


    protected function setUp(): void
    {
        $this->sshConnection = $this->createStub(SshConnection::class);
        $this->deviceRepository = $this->createStub(DeviceRepository::class);
        $this->logRepository = $this->createStub(LogRepository::class);
        $this->logger = $this->createStub(LoggerInterface::class);
        $this->deviceResourceRepository = $this->createStub(DeviceResourceRepository::class);
        $this->entityManager = $this->createStub(EntityManager::class);
        $this->updateLogParser = new UpdateLogParser();
        $this->logService = new LogService($this->entityManager, $this->logRepository, $this->logger);

        // BufferedOutput sammelt die Ausgabe -> mit $this->output->fetch() prüfen
        $this->output = new BufferedOutput();

        $this->service = new DeviceService(
            $this->sshConnection,
            new AptUpgradeParser(),
            new ResourceUsageParser(),
            $this->entityManager,
            $this->deviceResourceRepository,
            $this->updateLogParser,
            $this->logService
        );
    }

    public function test_offline_device_is_reported_and_returns_false(): void
    {
        $device = new Device("Test", "192.168.2.1", "user");
        $this->deviceRepository->method('getDevices')->willReturn([$device]);

        $result = $this->service->syncAvailableUpdates($device);

        $this->sshConnection->method('connection')->willThrowException(new \RuntimeException('Connection refused'));
        static::assertFalse($result);
    }

    public function test_wrong_user_is_reported_and_returns_false(): void
    {
        $device = new Device("Php Backend", "192.168.1.215", "test");

        $this->deviceRepository->method('getDevices')->willReturn([$device]);

        $result = $this->service->syncAvailableUpdates($device);

        $this->sshConnection->method('connection')->willThrowException(new AuthenticationException());
        static::assertFalse($result);
    }

    public function test_reachable_device_returns_true(): void
    {
        $ssh = $this->createStub(SSH2::class);
        $this->sshConnection->method('connection')->willReturn($ssh);
        $ssh->method('exec')->willReturn("Inst paket-a [1.0] (1.1 Ubuntu:24.04/noble-updates [amd64])");
        $device = new Device("Php Backend", "192.168.1.215", "michael", 22);

        $this->deviceRepository->method('getDevices')->willReturn([$device]);

        $result = $this->service->syncAvailableUpdates($device);

        static::assertTrue($result);
    }

    public function test_check_upgrade_with_missing_log_resets_flag(): void
    {
        $ssh = $this->createStub(SSH2::class);
        $this->sshConnection->method('connection')->willReturn($ssh);
        $ssh->method('exec')->willReturn("tail: cannot open '…': No such file or directory\n");
        $ssh->method('getExitStatus')->willReturn(1);

        $device = new Device("Php Backend", "192.168.1.215", "michael", 22);
        $device->upgradeStarted();
        $this->persistAndFlush($device);

        $this->service->checkDeviceUpdateFinished($device);

        /** @var Device $device */
        $device = $this->get(DeviceRepository::class)->findOneBySpecification(new DeviceByDeviceNameSpecification($device->getName()));

        static::assertNull($device->getUpgradeStartedAt());
    }

    public function test_check_upgrade_unreachable_and_timed_out_resets_flag(): void
    {
        $this->sshConnection->method('connection')->willThrowException(new \RuntimeException('Connection refused'));

        $device = new Device("Php Backend", "192.168.1.215", "michael", 22);
        $device->setUpgradeStartedAt(new \DateTimeImmutable()->modify("-" . "2" . "hours"));
        $this->persistAndFlush($device);

        $this->service->checkDeviceUpdateFinished($device);

        /** @var Device $device */
        $device = $this->get(DeviceRepository::class)->findOneBySpecification(new DeviceByDeviceNameSpecification($device->getName()));

        static::assertNull($device->getUpgradeStartedAt());
    }

    public function test_check_upgrade_succeeded_refreshes_update_list(): void
    {
        $ssh = $this->createStub(SSH2::class);
        $this->sshConnection->method('connection')->willReturn($ssh);

        $ssh->method('getExitStatus')->willReturn(0);

        $ssh->method('exec')->willReturnCallback(fn(string $command): string => match ($command) {
            AptCommand::GET_UPGRADE_LOG => "EXIT=0\n",
            AptCommand::SIMULATE_UPGRADE => "Inst paket-a [1.0] (1.1 Ubuntu:24.04/noble-updates [amd64])",
            default => "",
        });

        $device = new Device("Php Backend", "192.168.1.215", "michael", 22);
        $device->upgradeStarted();
        $this->persistAndFlush($device);

        $this->service->checkDeviceUpdateFinished($device);

        /** @var Device $device */
        $device = $this->get(DeviceRepository::class)->findOneBySpecification(new DeviceByDeviceNameSpecification($device->getName()));

        static::assertNull($device->getUpgradeStartedAt());
        static::assertCount(1, $device->getUpdates());
    }

    public function test_start_upgrade_unreachable_device_keeps_flag_null(): void
    {
        $this->sshConnection->method('connection')->willThrowException(new \RuntimeException('Connection refused'));

        $device = new Device("Php Backend", "xxx.xx.x.xxx", "michael", 22);

        $result = $this->service->upgradeDevice($device);

        static::assertNotSame(0, $result);
        static::assertNull($device->getUpgradeStartedAt());
    }
}
