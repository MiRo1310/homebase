<?php

namespace App\Entity;

use App\Repository\ScheduledJobs\ScheduledJobsRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ScheduledJobsRepository::class)]
class ScheduledJobs
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    private string $name;

    #[ORM\Column]
    private bool $success;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $lastRunAt;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $message = null;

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
     * @return string|null
     */
    public function getMessage(): ?string
    {
        return $this->message;
    }

    /**
     * @return bool
     */
    public function isSuccess(): bool
    {
        return $this->success;
    }

    /**
     * @return \DateTimeImmutable
     */
    public function getLastRunAt(): \DateTimeImmutable
    {
        return $this->lastRunAt;
    }

    /**
     * @param bool $success
     * @param string|null $message
     * @param \DateTimeImmutable|null $now
     * @return void
     */
    function recordRun(bool $success, ?string $message, ?\DateTimeImmutable $now = null): void
    {
        $this->message = $message;
        $this->success = $success;
        $this->lastRunAt = $now ?? new \DateTimeImmutable();
    }
}
