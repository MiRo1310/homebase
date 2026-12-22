<?php

namespace App\Entity;


use App\Enum\ChannelType;
use App\Enum\LevelType;
use App\Repository\Log\LogRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\Entity;

#[ORM\Index(name: 'idx_log_last_seen_at', columns: ['last_seen_at'])]
#[ORM\HasLifecycleCallbacks]
#[Entity(repositoryClass: LogRepository::class)]
class Log
{
    use Timestampable;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(enumType: LevelType::class)]
    private LevelType $level;

    #[ORM\Column(enumType: ChannelType::class)]
    private ChannelType $channel;

    #[ORM\Column]
    private int $count = 1;

    #[ORM\Column]
    private string $message;

    /** @var array<string, mixed>|null|list<array<string,mixed>> */
    #[ORM\Column(nullable: true, type: Types::JSON)]
    private ?array $context = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Device $device = null;

    #[ORM\Column]
    private \DateTimeImmutable $lastSeenAt;

    public function __construct(
        LevelType   $level,
        ChannelType $cannel,
        string      $message
    )
    {
        $this->setLevel($level);
        $this->setChannel($cannel);
        $this->setMessage($message);
        $this->lastSeenAt = new \DateTimeImmutable();
    }

    /**
     * @param \DateTimeImmutable $lastSeenAt
     */
    public function setLastSeenAt(\DateTimeImmutable $lastSeenAt): void
    {
        $this->lastSeenAt = $lastSeenAt;
    }

    /**
     * @return \DateTimeImmutable
     */
    public function getLastSeenAt(): \DateTimeImmutable
    {
        return $this->lastSeenAt;
    }

    /**
     * @return int
     */
    public function getCount(): int
    {
        return $this->count;
    }

    /**
     * @param int $count
     */
    public function setCount(int $count): void
    {
        $this->count = $count;
    }

    public function countUp(): int
    {
        $this->lastSeenAt = new \DateTimeImmutable();
        $this->count++;
        return $this->count;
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
    public function getMessage(): string
    {
        return $this->message;
    }

    /**
     * @param string $message
     */
    public function setMessage(string $message): void
    {
        $this->message = $message;
    }

    /**
     * @return Device|null
     */
    public function getDevice(): ?Device
    {
        return $this->device;
    }

    /**
     * @param Device|null $device
     */
    public function setDevice(?Device $device): void
    {
        $this->device = $device;
    }

    /**
     * @return ChannelType
     */
    public function getChannel(): ChannelType
    {
        return $this->channel;
    }

    /**
     * @param ChannelType $channel
     */
    public function setChannel(ChannelType $channel): void
    {
        $this->channel = $channel;
    }

    /**
     * @return array<string, mixed>|null|list<array<string,mixed>>
     */
    public function getContext(): ?array
    {
        return $this->context;
    }

    /**
     * @param array<string, mixed>|null|list<array<string,mixed>> $context
     */
    public function setContext(?array $context): void
    {
        $this->context = $context;
    }

    /**
     * @return LevelType
     */
    public function getLevel(): LevelType
    {
        return $this->level;
    }

    /**
     * @param LevelType $level
     */
    public function setLevel(LevelType $level): void
    {
        $this->level = $level;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function isSameLog(Log $log): bool
    {
        return
            $this->level === $log->getLevel() &&
            $this->isSameMessage($log) &&
            $this->device?->getId() === $log->getDevice()?->getId() &&
            $this->channel === $log->getChannel() &&
            $this->isSameException($log);
    }

    private function isSameMessage(Log $log): bool
    {
        $messageLong = $this->getContext()["messageLong"] ?? null;
        $newMessageLong = $log->getContext()["messageLong"] ?? null;

        return $this->message === $log->getMessage() && $messageLong === $newMessageLong;
    }

    private function isSameException(Log $log): bool
    {
        $exception = $this->getContext()["exception"] ?? null;
        $newException = $log->getContext()["exception"] ?? null;
        if (!$exception && !$newException) {
            return true;
        }
        if (!$exception || !$newException) {
            return false;
        }

        return
            ($exception["at"] ?? null) === ($newException["at"] ?? null) &&
            ($exception["class"] ?? null) === ($newException["class"] ?? null);
    }
}
