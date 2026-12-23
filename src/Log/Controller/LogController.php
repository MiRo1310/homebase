<?php

namespace App\Log\Controller;

use App\AppController;
use App\Components\Datatable\TableState;
use App\Log\Table\LogFilter;
use App\Log\Table\LogsTable;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class LogController extends AppController
{
    public function __construct(
        private readonly LogFilter $logFilter
    )
    {
    }

    #[Route("/logs", name: "app_logs")]
    public function showLogs(Request $request): Response
    {
        $state = TableState::fromRequest($request);
        $logs = $this->logFilter->getLogs($state->filters);

        return $this->render("logs/index.html.twig", ["table" => new LogsTable($logs, $state)]);
    }
}
