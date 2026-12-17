<?php

namespace App\Log\Service;

use App\Entity\Device;
use App\Entity\Log;
use App\Enum\ChannelType;
use App\Enum\LevelType;
use Doctrine\ORM\EntityManagerInterface;

class LogService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager
    )
    {
    }

    /**
     * @param LevelType $level
     * @param ChannelType $channel
     * @param string $message
     * @param Device|null $device
     * @param array<string, mixed>|null|list<array<string,mixed>> $context
     * @return Log
     * @throws \Doctrine\ORM\Exception\ORMException
     * @throws \Doctrine\ORM\OptimisticLockException
     */
    public function add(LevelType $level, ChannelType $channel, string $message, ?Device $device = null, ?array $context = null): Log
    {
        $log = new Log($level, $channel, $message);
        $log->setDevice($device);
        $log->setContext($context);

        $this->entityManager->persist($log);
        $this->entityManager->flush();
        return $log;
    }
}
