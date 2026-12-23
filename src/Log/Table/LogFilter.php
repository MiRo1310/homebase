<?php

namespace App\Log\Table;

use App\Components\Datatable\TableState;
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
     * @param TableState $state
     * @return list<Log>
     */
    public function getLogs(TableState $state): array
    {
        $orderBy = $state->orderBy;
        return $this->logRepository->findBy($state->filters, $orderBy ?? ['createdAt' => 'desc'], 200);
    }

}
