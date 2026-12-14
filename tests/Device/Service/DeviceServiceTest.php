<?php

namespace App\Tests\Device\Service;

use App\Device\Apt\AptCommand;
use App\Device\Apt\AptUpgradeParser;
use App\Device\Parser\UpdateLogParser;
use App\Device\Resource\ResourceUsageParser;
use App\Device\Service\DeviceService;
use App\Entity\Device;
use App\Repository\Device\DeviceByDeviceNameSpecification;
use App\Repository\Device\DeviceRepository;
use App\Repository\DeviceResource\DeviceResourceRepository;
use App\Ssh\SshConnection;
use App\Tests\Helper\KernelTestCase;
use Doctrine\ORM\EntityManager;
use phpseclib4\Net\SSH2;
use PHPUnit\Framework\MockObject\Stub;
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


    protected function setUp(): void
    {
        $this->sshConnection = $this->createStub(SshConnection::class);
        $this->deviceRepository = $this->createStub(DeviceRepository::class);
        $this->deviceResourceRepository = $this->createStub(DeviceResourceRepository::class);
        $this->entityManager = $this->createStub(EntityManager::class);
        $this->updateLogParser = new UpdateLogParser();

        // BufferedOutput sammelt die Ausgabe -> mit $this->output->fetch() prüfen
        $this->output = new BufferedOutput();

        $this->service = new DeviceService(
            $this->sshConnection,
            new AptUpgradeParser(),
            new ResourceUsageParser(),
            $this->deviceRepository,
            $this->entityManager,
            $this->deviceResourceRepository,
            $this->updateLogParser
        );
    }

    public function test_unknown_device_returns_false(): void
    {
        $result = $this->service->syncDeviceUpdates($this->output, "unknown");

        static::assertFalse($result);
        static::assertStringContainsString("No devices found.", $this->output->fetch());
    }

    public function test_offline_device_is_reported_and_returns_false(): void
    {
        $device = new Device("Test", "192.168.2.1", "user");
        $this->deviceRepository->method('getDevices')->willReturn([$device]);

        $result = $this->service->syncDeviceUpdates($this->output);

        $this->sshConnection->method('connection')->willThrowException(new \RuntimeException('Connection refused'));
        static::assertFalse($result);
    }

    public function test_wrong_user_is_reported_and_returns_false(): void
    {
        $device = new Device("Php Backend", "192.168.1.215", "test");

        $this->deviceRepository->method('getDevices')->willReturn([$device]);

        $result = $this->service->syncDeviceUpdates($this->output);

        $this->sshConnection->method('connection')->willThrowException(new AuthenticationException());
        static::assertFalse($result);
    }

    public function test_one_failing_device_does_not_stop_the_others(): void
    {
        $ssh = $this->createStub(SSH2::class);
        $this->sshConnection->method('connection')->willReturnCallback(function (string $host) use ($ssh): SSH2 {
            if ($host === '192.168.1.216') {
                throw new \RuntimeException('Connection refused');
            }

            return $ssh;
        });
        $ssh->method('exec')->willReturn("Inst paket-a [1.0] (1.1 Ubuntu:24.04/noble-updates [amd64])");
        $device = new Device("Php Backend", "192.168.1.215", "michael", 22);
        $device2 = new Device("Php Backend2", "192.168.1.216", "michael", 22);

        $this->deviceRepository->method('getDevices')->willReturn([$device, $device2]);

        $result = $this->service->syncDeviceUpdates($this->output);

        static::assertFalse($result);
        $output = $this->output->fetch();
        static::assertStringContainsString("Device 'Php Backend' has 1 Update(s)", $output);
        static::assertStringContainsString("Device 'Php Backend2' failed: Connection refused", $output);
        static::assertStringContainsString("For 1 devices failed to get update Infos.", $output);
    }

    public function test_reachable_device_returns_true(): void
    {
        $ssh = $this->createStub(SSH2::class);
        $this->sshConnection->method('connection')->willReturn($ssh);
        $ssh->method('exec')->willReturn("Inst paket-a [1.0] (1.1 Ubuntu:24.04/noble-updates [amd64])");
        $device = new Device("Php Backend", "192.168.1.215", "michael", 22);

        $this->deviceRepository->method('getDevices')->willReturn([$device]);

        $result = $this->service->syncDeviceUpdates($this->output);

        static::assertTrue($result);
        static::assertStringContainsString("Device 'Php Backend' has 1 Update(s)", $this->output->fetch());
    }


    public function test_refresh_package_lists_unknown_device_returns_false(): void
    {
        $ssh = $this->createStub(SSH2::class);
        $this->sshConnection->method('connection')->willReturn($ssh);

        $device = new Device("Php Backend", "192.168.1.215", "michael", 22);

        $this->deviceRepository->method('getDevices')->willReturn([$device]);

        $result = $this->service->refreshPackageLists($this->output, "Unknown device name");

        static::assertFalse($result);
    }

    public function test_refresh_package_lists_exit_status_0_returns_true(): void
    {
        $ssh = $this->createStub(SSH2::class);
        $this->sshConnection->method('connection')->willReturn($ssh);
        $ssh->method('exec')->willReturn("");
        $ssh->method('getExitStatus')->willReturn(0);
        $device = new Device("Php Backend", "192.168.1.215", "michael", 22);

        $this->deviceRepository->method('getDevices')->willReturn([$device]);

        $result = $this->service->refreshPackageLists($this->output, $device->getName());

        static::assertTrue($result);
        static::assertStringContainsString("Refreshing device package list for '" . $device->getName() . "' was successfully.", $this->output->fetch());
    }

    public function test_refresh_package_lists_exit_status_not_0_returns_false(): void
    {
        $ssh = $this->createStub(SSH2::class);
        $this->sshConnection->method('connection')->willReturn($ssh);
        $ssh->method('exec')->willReturn("sudo: a password is required");
        $ssh->method('getExitStatus')->willReturn(1);
        $device = new Device("Php Backend", "192.168.1.215", "michael", 22);

        $this->deviceRepository->method('findOneBySpecification')->willReturn($device);

        $result = $this->service->refreshPackageLists($this->output, $device->getName());

        static::assertFalse($result);
    }

    public function test_refresh_package_lists_connection_error_returns_false(): void
    {
        $ssh = $this->createStub(SSH2::class);
        $this->sshConnection->method('connection')->willThrowException(new AuthenticationException("Error login, check user"));
        $ssh->method('exec')->willReturn("");
        $ssh->method('getExitStatus')->willReturn(0);
        $device = new Device("Php Backend", "192.168.1.215", "michael", 22);

        $this->deviceRepository->method('getDevices')->willReturn([$device]);

        $result = $this->service->refreshPackageLists($this->output, $device->getName());

        static::assertFalse($result);
        static::assertStringContainsString("Error login, check user", $this->output->fetch());
    }

    public function test_refresh_package_lists_one_failing_device_does_not_stop_the_others(): void
    {
        $sshOk = $this->createStub(SSH2::class);
        $sshOk->method('getExitStatus')->willReturn(0);

        $sshFail = $this->createStub(SSH2::class);
        $sshFail->method('exec')->willReturn('sudo: a password is required');
        $sshFail->method('getExitStatus')->willReturn(1);

        $this->sshConnection->method('connection')->willReturnCallback(
            fn(string $host): SSH2 => $host === '192.168.1.216' ? $sshFail : $sshOk
        );

        $device = new Device("Php Backend", "192.168.1.215", "michael", 22);
        $device2 = new Device("Php Backend2", "192.168.1.216", "michael", 22);

        $this->deviceRepository->method('getDevices')->willReturn([$device, $device2]);

        $result = $this->service->refreshPackageLists($this->output);

        static::assertFalse($result);
        $output = $this->output->fetch();
        static::assertStringContainsString("Refreshing device package list for '" . $device->getName() . "' was successfully.", $output);
        static::assertStringContainsString("sudo: a password is required", $output);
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

        $result = $this->service->startDeviceInstall($device);

        static::assertNotSame(0, $result);
        static::assertNull($device->getUpgradeStartedAt());
    }
}
