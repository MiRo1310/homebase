<?php

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: null)]
class ReleaseInfo
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(unique: true, length: 255)]
    private string $name;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $latestVersion = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $installedVersion = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $publishedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $installedCheckedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $checkedAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $updateStartedAt = null;

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    /**
     * @param DateTimeImmutable|null $updateStartedAt
     */
    public function setUpdateStartedAt(?DateTimeImmutable $updateStartedAt): void
    {
        $this->updateStartedAt = $updateStartedAt;
    }

    /**
     * @return DateTimeImmutable|null
     */
    public function getUpdateStartedAt(): ?DateTimeImmutable
    {
        return $this->updateStartedAt;
    }

    public function updateStarted(): void
    {
        if ($this->updateStartedAt === null) {
            $this->updateStartedAt = new DateTimeImmutable();
        }
    }

    public function updateFinished(): void
    {
        $this->updateStartedAt = null;
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return DateTimeImmutable
     */
    public function getCheckedAt(): DateTimeImmutable
    {
        return $this->checkedAt;
    }

    /**
     * @return string|null
     */
    public function getLatestVersion(): ?string
    {
        return $this->latestVersion;
    }

    /**
     * @return DateTimeImmutable|null
     */
    public function getPublishedAt(): DateTimeImmutable|null
    {
        return $this->publishedAt;
    }

    /**
     * @return string|null
     */
    public function getInstalledVersion(): ?string
    {
        return $this->installedVersion;
    }

    /**
     * @return DateTimeImmutable|null
     */
    public function getInstalledCheckedAt(): ?DateTimeImmutable
    {
        return $this->installedCheckedAt;
    }

    /**
     * @param string|null $latestVersion
     * @param DateTimeImmutable|null $publishedAt
     * @param DateTimeImmutable|null $now
     * @return void
     */
    public function markChecked(?string $latestVersion, ?string $installedVersion, ?DateTimeImmutable $publishedAt, ?DateTimeImmutable $now = null): void
    {
        $this->latestVersion = $latestVersion ?? $this->latestVersion;
        $this->installedVersion = $installedVersion ?? $this->installedVersion;
        $this->publishedAt = $publishedAt ?? $this->publishedAt;
        $this->checkedAt = $now ?? new DateTimeImmutable();
        $this->installedCheckedAt = $installedVersion ? new DateTimeImmutable() : $this->installedCheckedAt;

        if (!$this->hasUpdates()) {
            $this->updateFinished();
        }
    }

    public function hasUpdates(): bool
    {
        return $this->latestVersion !== $this->installedVersion;
    }
}
