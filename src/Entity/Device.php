<?php

declare(strict_types=1);

namespace App\Entity;

use App\Device\Enum\UpdateType;
use App\EndOfLife\DeviceStatus;
use App\Repository\Device\DeviceRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\HasLifecycleCallbacks]
#[ORM\Entity(repositoryClass: DeviceRepository::class)]
#[UniqueEntity(fields: ['name'], message: 'Ein Gerät mit diesem Namen existiert bereits.')]
class Device
{
    use Timestampable;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** @var Collection<int, DeviceUpdate> für IDE/PHPStan: Liste von DeviceUpdate-Objekten, Schlüssel int */
    #[ORM\OneToMany(targetEntity: DeviceUpdate::class, mappedBy: 'device', orphanRemoval: true, cascade: ['persist'])] // ein Gerät -> viele Updates; mappedBy = Property $device in DeviceUpdate; orphanRemoval = aus der Liste entfernt -> beim flush() aus der DB gelöscht; cascade persist = neu zur Liste hinzugefügte Updates werden beim flush() automatisch gespeichert (nur Doctrine/PHP, keine Migration nötig)
    private Collection $updates; // Doctrine\Common\Collections\Collection (Interface); Doctrine füllt sie beim Laden selbst

    #[ORM\OneToOne(mappedBy: 'device')]   // mappedBy = Property $device in DeviceResource
    private ?DeviceResource $resource = null; // nullable: ein neues Gerät hat noch keine Messung

    #[Assert\NotBlank(message: 'Bitte einen Namen angeben.')]
    #[ORM\Column(length: 50, unique: true)]
    private string $name;

    #[Assert\NotBlank(message: 'Bitte einen Host angeben.')]
    #[ORM\Column(length: 255)]
    private string $host;

    #[Assert\NotBlank]
    #[ORM\Column]
    private int $port = 22;

    #[Assert\NotBlank(message: 'Bitte einen Username angeben.')]
    #[ORM\Column(length: 20)]
    private string $username;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $upgradeStartedAt = null;

    #[ORM\Column]
    private bool $active = true;

    #[ORM\Column]
    private bool $upgradeAllowed = true;

    public function __construct(string $name, string $host, string $username, int $port = 22)
    {
        $this->name = $name;
        $this->host = $host;
        $this->username = $username;
        $this->port = $port;
        $this->updates = new ArrayCollection();
    }

    /**
     * @param bool $upgradeAllowed
     */
    public function setUpgradeAllowed(bool $upgradeAllowed): void
    {
        $this->upgradeAllowed = $upgradeAllowed;
    }

    /**
     * @return bool
     */
    public function isUpgradeAllowed(): bool
    {
        return $this->upgradeAllowed;
    }

    /**
     * @param bool $active
     */
    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    /**
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->active;
    }

    /**
     * @param string $host
     */
    public function setHost(string $host): void
    {
        $this->host = $host;
    }

    /**
     * @return string
     */
    public function getHost(): string
    {
        return $this->host;
    }

    /**
     * @param string $name
     */
    public function setName(string $name): void
    {
        $this->name = $name;
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @param int $port
     */
    public function setPort(int $port): void
    {
        $this->port = $port;
    }

    /**
     * @return int
     */
    public function getPort(): int
    {
        return $this->port;
    }

    /**
     * @param string $username
     */
    public function setUsername(string $username): void
    {
        $this->username = $username;
    }

    /**
     * @return string
     */
    public function getUsername(): string
    {
        return $this->username;
    }

    /**
     * @return Collection<int, DeviceUpdate>
     */
    public function getUpdates(): Collection
    {
        return $this->updates;
    }

    /**
     * @param Collection<int, DeviceUpdate> $updates
     */
    public function setUpdates(Collection $updates): void
    {
        $this->updates = $updates;
    }

    /**
     * @return DeviceResource|null
     */
    public function getResource(): ?DeviceResource
    {
        return $this->resource;
    }

    /**
     * @param \DateTimeImmutable|null $upgradeStartedAt
     */
    public function setUpgradeStartedAt(?\DateTimeImmutable $upgradeStartedAt): void
    {
        $this->upgradeStartedAt = $upgradeStartedAt;
    }

    public function upgradeStarted(): void
    {
        $this->upgradeStartedAt = new \DateTimeImmutable();
    }

    public function resetUpgradeStarted(): void
    {
        $this->upgradeStartedAt = null;
    }

    /**
     * @return \DateTimeImmutable|null
     */
    public function getUpgradeStartedAt(): ?\DateTimeImmutable
    {
        return $this->upgradeStartedAt;
    }

    /**
     * @return array<string, int>
     */
    public function getUpdateTypesCount(): array
    {
        $updates = [

        ];
        $updates[UpdateType::Total->value] = $this->updates->count() ?: 0;
        $updates[UpdateType::Security->value] = $this->updates->filter(static fn($update): bool => str_contains($update->getOrigin(), "security"))->count();
        $updates[UpdateType::Regular->value] = $this->updates->filter(static fn($update): bool => !str_contains($update->getOrigin(), "security"))->count();
        return $updates;
    }

    /**
     * @param array<string, DeviceStatus> $statuses
     * @return bool
     */
    public function isLatestOsVersion(array $statuses): bool
    {
        $versions = $this->getVersions($statuses);
        $comparison = $this->getResource()?->getOsId() !== 'debian' ? $versions?->lts : $versions?->latest;

        return $this->getResource()?->getOsVersionId() === $comparison?->getName();
    }

    /**
     * @param array<string, DeviceStatus> $deviceStatuses
     * @return DeviceStatus|null
     */
    public function getVersions(array $deviceStatuses): DeviceStatus|null
    {
        /** @var null|DeviceStatus $status */
        $status = $deviceStatuses[$this->getName()];
        return $status;
    }

    /**
     * @param array<string, DeviceStatus> $deviceStatuses
     * @return string
     */
    public function getVersionClass(array $deviceStatuses): string
    {
        return $this->isLatestOsVersion($deviceStatuses) ? "text-green-500" : "text-yellow-500";
    }
}
