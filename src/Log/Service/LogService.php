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
     * @param array<string, mixed>|null $context
     * @return Log
     * @throws \Doctrine\ORM\Exception\ORMException
     * @throws \Doctrine\ORM\OptimisticLockException
     */
    public function add(LevelType $level, ChannelType $channel, string $message, ?Device $device = null, ?array $context = null, ?\Throwable $exception = null): Log
    {
        $messageLength = mb_strlen($message);

        $log = new Log($level, $channel, str_split($message, 250)[0]);
        $log->setDevice($device);

        if ($messageLength > 250) [
            $context = array_merge($context ?? [], ["messageLong" => $message])
        ];
        $log->setContext($this->exceptionContext($context, $this->getAt($exception)));

        $this->entityManager->persist($log);
        $this->entityManager->flush();
        return $log;
    }

    /**
     * @param array<string, mixed>|null $context
     * @param array<string,mixed> $trace
     * @return array<string,mixed>
     */
    private function exceptionContext(?array $context, array $trace): array
    {
        return [...($context ?? []), 'exception' => $trace];
    }

    /**
     * @param \Throwable|null $exception
     * @return array<string,mixed>
     */
    private function getAt(?\Throwable $exception)
    {
        if (!$exception) {
            return [];
        }

        return [
            'class' => $exception::class,
            'at' => $exception->getFile() . ':' . $exception->getLine(),
            'trace' => $this->ownTrace($exception),
        ];
    }


    /**
     * @param \Throwable $exception
     * @return list<array<string,mixed>>
     */
    private function ownTrace(\Throwable $exception): array
    {
        return array_values(array_filter(
            $exception->getTrace(),
            fn(array $step) => isset($step['file']) && !str_contains($step['file'], '/vendor/'),
        ));
    }
}
