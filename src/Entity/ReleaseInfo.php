<?php

namespace App\Entity;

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

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $publishedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $checkedAt;

    public function __construct(string $name)
    {
        $this->name = $name;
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
     * @return \DateTimeImmutable
     */
    public function getCheckedAt(): \DateTimeImmutable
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
     * @return \DateTimeImmutable|null
     */
    public function getPublishedAt(): \DateTimeImmutable|null
    {
        return $this->publishedAt;
    }

    /**
     * @param string|null $latestVersion
     * @param \DateTimeImmutable|null $publishedAt
     * @param \DateTimeImmutable|null $now
     * @return void
     */
    public function markChecked(?string $latestVersion, ?\DateTimeImmutable $publishedAt, ?\DateTimeImmutable $now = null): void
    {
        $this->latestVersion = $latestVersion;
        $this->publishedAt = $publishedAt;
        $this->checkedAt = $now ?? new \DateTimeImmutable();
    }
}
