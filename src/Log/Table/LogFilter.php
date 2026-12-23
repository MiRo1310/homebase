<?php

namespace App\Log\Table;

use App\Entity\Log;
use App\Repository\Log\LogRepository;

class LogFilter
{
    public function __construct(
        private readonly LogRepository $logRepository,
    )
    {
    }

    /**
     * @param array<mixed> $filters
     * @return list<Log>
     */
    public function getLogs(array $filters): array
    {
        return $this->logRepository->findBy($filters, ['createdAt' => 'DESC'], 200);
    }

}
