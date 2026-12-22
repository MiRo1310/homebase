<?php

namespace App\Tests\Device\Command;

use App\Device\Apt\AptCommand;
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
use Doctrine\ORM\EntityManagerInterface;
use phpseclib4\Net\SSH2;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * Prüf-Job app:device:install:finished (DeviceCommands::watch).
 * Reiner Unit-Test: echter DeviceService und echter Parser, aber SSH, Repository und EntityManager als Stubs.
 * Es wird also nie ein echtes Gerät angesprochen.
 */
class  DeviceCommandsUpgradeTest extends KernelTestCase
{
    /**
     * Zwei Geräte mit gesetztem Flag, das ERSTE ist nicht erreichbar (connection wirft Exception).
     * Erwartet: Das zweite, erreichbare Gerät wird trotzdem geprüft (Log "EXIT=0" -> Flag null),
     * und der Command bricht nicht mit einer Exception ab.
     */
    public function test_unreachable_device_does_not_stop_other_devices(): void
    {
        $unreachable = new Device("Offline", "192.168.1.216", "michael", 22);
        $unreachable->upgradeStarted();
        $reachable = new Device("Online", "192.168.1.215", "michael", 22);
        $reachable->upgradeStarted();

        // Erreichbares Gerät: Upgrade ist fertig, Simulation liefert keine Updates mehr
        $ssh = $this->createStub(SSH2::class);
        $ssh->method('getExitStatus')->willReturn(0);
        $ssh->method('exec')->willReturnCallback(fn(string $command): string => match ($command) {
            AptCommand::GET_UPGRADE_LOG => "EXIT=0\n",
            default => "",
        });

        $sshConnection = $this->createStub(SshConnection::class);
        $sshConnection->method('connection')->willReturnCallback(
            function (string $host) use ($ssh): SSH2 {
                if ($host === '192.168.1.216') {
                    throw new \RuntimeException('Connection refused');
                }

                return $ssh;
            }
        );

        // Reihenfolge ist Absicht: das nicht erreichbare Gerät zuerst. Bricht die Schleife bei der Exception ab,
        // wird das zweite Gerät nie geprüft und der Test schlägt fehl
        $deviceRepository = $this->createStub(DeviceRepository::class);
        $deviceRepository->method('findBySpecification')->willReturn([$unreachable, $reachable]);
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $logRepository = $this->createStub(LogRepository::class);
        $logger = $this->createStub(LoggerInterface::class);
        $deviceService = new DeviceService(
            $sshConnection,
            new AptUpgradeParser(),
            new ResourceUsageParser(),
            $entityManager,
            $this->createStub(DeviceResourceRepository::class),
            new UpdateLogParser(),
            new LogService($entityManager, $logRepository, $logger)
        );
        $commands = new DeviceCommands($deviceService, $deviceRepository);

        $commands->watch(new BufferedOutput());

        static::assertNull($reachable->getUpgradeStartedAt(), 'Erreichbares Gerät wurde nicht geprüft');
        static::assertNotNull($unreachable->getUpgradeStartedAt(), 'Flag des nicht erreichbaren Geräts darf bleiben (Upgrade läuft evtl. noch)');
    }

}
