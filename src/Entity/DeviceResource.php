<?php

namespace App\Entity;

use App\Repository\DeviceResource\DeviceResourceRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\HasLifecycleCallbacks]
#[ORM\Entity(repositoryClass: DeviceResourceRepository::class)]
class DeviceResource
{
    use Timestampable;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'resource')]                 // inversedBy nur, wenn Device eine Gegen-Property bekommt
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]  // Pflicht; Gerät gelöscht -> DeviceResource wird mitgelöscht
    private Device $device;

    #[ORM\Column(length: 100)]
    private string $osPrettyName;

    #[ORM\Column(length: 50)]
    private string $osName;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $osVersion = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $osVersionCodenName = null;

    #[ORM\Column(nullable: true)]
    private ?float $cpuUsagePercent = null;

    #[ORM\Column]
    private float $cores;

    #[ORM\Column(type: Types::BIGINT, nullable: true)]
    private ?int $memTotal = null;

    #[ORM\Column(type: Types::BIGINT, nullable: true)]
    private ?int $memAvailable;

    #[ORM\Column(type: Types::BIGINT, nullable: true)]
    private ?int $swapTotal = null;

    #[ORM\Column(type: Types::BIGINT, nullable: true)]
    private ?int $swapFree = null;

    #[ORM\Column(type: Types::BIGINT)]
    private int $oneBlocks;

    #[ORM\Column(type: Types::BIGINT)]
    private int $diskUsed;

    #[ORM\Column(type: Types::BIGINT)]
    private int $diskAvailable;

    #[ORM\Column(length: 10)]
    private string $diskCapacity;

    #[ORM\Column(length: 100)]
    private string $mountedOn;

    #[ORM\Column(length: 255)]
    private string $filesystem;

    #[ORM\Column]
    private int $uptimeSeconds;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $osVersionId = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $osId = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $nodeVersion = null;

    public function __construct(Device $device)
    {
        $this->device = $device;
    }

    /**
     * @return string|null
     */
    public function getNodeVersion(): ?string
    {
        return $this->nodeVersion;
    }

    /**
     * @param string|null $nodeVersion
     */
    public function setNodeVersion(?string $nodeVersion): void
    {
        $this->nodeVersion = $nodeVersion;
    }

    /**
     * @param string|null $osId
     */
    public function setOsId(?string $osId): void
    {
        $this->osId = $osId;
    }

    /**
     * @return string|null
     */
    public function getOsId(): ?string
    {
        return $this->osId;
    }

    /**
     * @param string|null $osVersionId
     */
    public function setOsVersionId(?string $osVersionId): void
    {
        $this->osVersionId = $osVersionId;
    }

    /**
     * @return string|null
     */
    public function getOsVersionId(): ?string
    {
        return $this->osVersionId;
    }

    public function setMemTotal(?int $memTotal): void
    {
        $this->memTotal = $memTotal;
    }

    public function getMemTotal(): ?int
    {
        return $this->memTotal;
    }

    public function setDevice(Device $device): void
    {
        $this->device = $device;
    }

    public function getDevice(): Device
    {
        return $this->device;
    }

    public function setOsName(string $osName): void
    {
        $this->osName = $osName;
    }

    public function getOsName(): string
    {
        return $this->osName;
    }

    public function setCores(float $cores): void
    {
        $this->cores = $cores;
    }

    public function getCores(): float
    {
        return $this->cores;
    }

    public function setCpuUsagePercent(?float $cpuUsagePercent): void
    {
        $this->cpuUsagePercent = $cpuUsagePercent;
    }

    public function getCpuUsagePercent(): float|null
    {
        return $this->cpuUsagePercent;
    }

    public function setDiskAvailable(int $diskAvailable): void
    {
        $this->diskAvailable = $diskAvailable;
    }

    public function getDiskAvailable(): int
    {
        return $this->diskAvailable;
    }

    public function setDiskCapacity(string $diskCapacity): void
    {
        $this->diskCapacity = $diskCapacity;
    }

    public function getDiskCapacity(): string
    {
        return $this->diskCapacity;
    }

    public function setDiskUsed(int $diskUsed): void
    {
        $this->diskUsed = $diskUsed;
    }

    public function getDiskUsed(): int
    {
        return $this->diskUsed;
    }

    public function setFilesystem(string $filesystem): void
    {
        $this->filesystem = $filesystem;
    }

    public function getFilesystem(): string
    {
        return $this->filesystem;
    }

    public function setMemAvailable(?int $memAvailable): void
    {
        $this->memAvailable = $memAvailable;
    }

    public function getMemAvailable(): ?int
    {
        return $this->memAvailable;
    }

    public function setMountedOn(string $mountedOn): void
    {
        $this->mountedOn = $mountedOn;
    }

    public function getMountedOn(): string
    {
        return $this->mountedOn;
    }

    public function setOneBlocks(int $oneBlocks): void
    {
        $this->oneBlocks = $oneBlocks;
    }

    public function getOneBlocks(): int
    {
        return $this->oneBlocks;
    }

    public function setOsPrettyName(string $osPrettyName): void
    {
        $this->osPrettyName = $osPrettyName;
    }

    public function getOsPrettyName(): string
    {
        return $this->osPrettyName;
    }

    public function setSwapFree(?int $swapFree): void
    {
        $this->swapFree = $swapFree;
    }

    public function getSwapFree(): ?int
    {
        return $this->swapFree;
    }

    public function setSwapTotal(?int $swapTotal): void
    {
        $this->swapTotal = $swapTotal;
    }

    public function getSwapTotal(): ?int
    {
        return $this->swapTotal;
    }

    public function setUptimeSeconds(int $uptimeSeconds): void
    {
        $this->uptimeSeconds = $uptimeSeconds;
    }

    public function getUptimeSeconds(): int
    {
        return $this->uptimeSeconds;
    }

    public function setOsVersion(?string $osVersion): void
    {
        $this->osVersion = $osVersion;
    }

    public function getOsVersion(): ?string
    {
        return $this->osVersion;
    }

    public function setOsVersionCodenName(?string $osVersionCodenName): void
    {
        $this->osVersionCodenName = $osVersionCodenName;
    }

    public function getOsVersionCodenName(): ?string
    {
        return $this->osVersionCodenName;
    }

    /**
     * @param int|null $id
     */
    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSwapUsed(): int
    {
        return $this->swapTotal - $this->swapFree;
    }

    public function getMemUsed(): int
    {
        return ($this->memTotal ?? 0) - ($this->memAvailable ?? 0);
    }

}
