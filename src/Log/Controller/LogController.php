<?php

namespace App\Log\Controller;

use App\AppController;
use App\Components\Datatable\TableState;
use App\Log\Table\LogsTable;
use App\Repository\Log\LogRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class LogController extends AppController
{
    public function __construct(
        private readonly LogRepository $logRepository
    )
    {
    }

    #[Route("/logs", name: "app_logs")]
    public function showLogs(Request $request): Response
    {
        $logs = $this->logRepository->findBy([], ['createdAt' => 'DESC'], 200);
        return $this->render("logs/index.html.twig", ["table" => new LogsTable($logs, TableState::fromRequest($request))]);
    }
}
