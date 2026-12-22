<?php

namespace App\Tests\Device\Command;

use App\Device\Apt\AptUpgradeParser;
use App\Device\Command\DeviceCommands;
use App\Device\Parser\UpdateLogParser;
use App\Device\Resource\ResourceUsageParser;
use App\Device\Service\DeviceService;
use App\Entity\Device;
use App\Log\Service\LogService;
use App\Repository\Device\DeviceRepository;
use App\Repository\DeviceResource\DeviceResourceRepository;
use App\Repository\Log\LogRepository;
use App\Ssh\SshConnection;
use App\Tests\Helper\KernelTestCase;
use Doctrine\ORM\EntityManager;
use phpseclib4\Net\SSH2;
use PHPUnit\Framework\MockObject\Stub;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

class DeviceCommandTest extends KernelTestCase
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


    public function test_unknown_device_returns_1(): void
    {
        $command = new DeviceCommands($this->service, $this->deviceRepository);
        $result = $command->syncDeviceUpdates($this->output, "unknown");

        static::assertSame(Command::FAILURE, $result);
        static::assertStringContainsString("No devices found.", $this->output->fetch());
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

        $command = new DeviceCommands($this->service, $this->deviceRepository);
        $result = $command->syncDeviceUpdates($this->output);

        static::assertSame(Command::FAILURE, $result);
    }

    public function test_refresh_package_lists_unknown_device_returns_1(): void
    {
        $ssh = $this->createStub(SSH2::class);
        $this->sshConnection->method('connection')->willReturn($ssh);

        $device = new Device("Php Backend", "192.168.1.215", "michael", 22);

        $this->deviceRepository->method('getDevices')->willReturn([$device]);
        $command = new DeviceCommands($this->service, $this->deviceRepository);
        $result = $command->refreshPackageLists($this->output, "Unknown device name");

        static::assertSame(Command::FAILURE, $result);
    }

    public function test_refresh_package_lists_exit_status_0_returns_1(): void
    {
        $ssh = $this->createStub(SSH2::class);
        $this->sshConnection->method('connection')->willReturn($ssh);
        $ssh->method('exec')->willReturn("");
        $ssh->method('getExitStatus')->willReturn(0);
        $device = new Device("Php Backend", "192.168.1.215", "michael", 22);

        $this->deviceRepository->method('getDevices')->willReturn([$device]);
        $command = new DeviceCommands($this->service, $this->deviceRepository);
        $result = $command->refreshPackageLists($this->output, $device->getName());

        static::assertSame(Command::FAILURE, $result);
    }

    public function test_refresh_package_lists_exit_status_not_0_returns_0(): void
    {
        $ssh = $this->createStub(SSH2::class);
        $this->sshConnection->method('connection')->willReturn($ssh);
        $ssh->method('exec')->willReturn("sudo: a password is required");
        $ssh->method('getExitStatus')->willReturn(1);
        $device = new Device("Php Backend", "192.168.1.215", "michael", 22);

        $this->deviceRepository->method('findOneBySpecification')->willReturn($device);
        $command = new DeviceCommands($this->service, $this->deviceRepository);
        $result = $command->refreshPackageLists($this->output, $device->getName());

        static::assertSame(Command::FAILURE, $result);
    }

    public function test_refresh_package_lists_connection_error_returns_false(): void
    {
        $ssh = $this->createStub(SSH2::class);
        $this->sshConnection->method('connection')->willThrowException(new AuthenticationException("Error login, check user"));
        $ssh->method('exec')->willReturn("");
        $ssh->method('getExitStatus')->willReturn(0);
        $device = new Device("Php Backend", "192.168.1.215", "michael", 22);

        $this->deviceRepository->method('getDevices')->willReturn([$device]);
        $command = new DeviceCommands($this->service, $this->deviceRepository);
        $result = $command->refreshPackageLists($this->output, $device->getName());

        static::assertSame(Command::FAILURE, $result);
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
        $command = new DeviceCommands($this->service, $this->deviceRepository);
        $result = $command->refreshPackageLists($this->output);

        static::assertSame(Command::FAILURE, $result);
    }

}
