<?php

namespace App\Log\Service;

use App\Entity\Device;
use App\Entity\Log;
use App\Enum\ChannelType;
use App\Enum\LevelType;
use App\Repository\Log\LogRepository;
use App\Repository\Log\LogsByTimeWindowSpecification;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class LogService
{

    private const int MAX_MESSAGE_LENGTH = 250;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly LogRepository          $logRepository,
        private readonly LoggerInterface        $logger
    )
    {
    }

    /**
     * @param LevelType $level
     * @param ChannelType $channel
     * @param string $message
     * @param Device|null $device
     * @param array<string, mixed>|null $context
     * @return Log|null
     * @throws \Doctrine\ORM\Exception\ORMException
     * @throws \Doctrine\ORM\OptimisticLockException
     */
    public function add(LevelType $level, ChannelType $channel, string $message, ?Device $device = null, ?array $context = null, ?\Throwable $exception = null): Log|null
    {
        try {
            $lastLogs = $this->logRepository->findBySpecification(new LogsByTimeWindowSpecification());

            $messageLength = mb_strlen($message);

            $log = new Log($level, $channel, mb_substr($message, 0, self::MAX_MESSAGE_LENGTH));
            $log->setDevice($device);

            if ($messageLength > self::MAX_MESSAGE_LENGTH) {
                $context = array_merge($context ?? [], ["messageLong" => $message]);
            };
            $context = $this->exceptionContext($context, $this->getAt($exception));
            $log->setContext($context);

            foreach ($lastLogs as $lastLog) {
                if ($lastLog->isSameLog($log)) {
                    $lastLog->countUp();
                    $lastLog->setContext($context);
                    $this->entityManager->flush();
                    return $lastLog;
                }
            }

            $this->entityManager->persist($log);
            $this->entityManager->flush();
            return $log;
        } catch (\Throwable $e) {
            $this->logger->critical('LogService konnte nicht in die DB schreiben', [
                'logError' => $exception,
                'message' => $message,
                'exception' => $e,
            ]);
            return null;
        }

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
