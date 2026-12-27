<?php

namespace App\Log\Controller;

use App\AppController;
use App\Components\Datatable\Enum\TableIdEnum;
use App\Components\Datatable\Service\TableCookieStore;
use App\Components\Datatable\TableState;
use App\Components\Datatable\TableUniqueIdentifier;
use App\Log\Table\LogsTable;
use App\Repository\Log\LogRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class LogController extends AppController
{
    public function __construct(
        private readonly LogRepository    $logRepository,
        private readonly TableCookieStore $cookieStore
    )
    {
    }

    #[Route("/logs", name: "app_logs")]
    public function showLogs(Request $request): Response
    {
        $tableIdentifier = new TableUniqueIdentifier(TableIdEnum::Log);
        $state = TableState::fromRequest($request);
        $table = new LogsTable($state);

        $logs = $this->logRepository->logsByTable($table);
        $total = $this->logRepository->count($table->activeFilters());

        $table->enablePagination();
        $table->setTotalCount($total);
        $table->setVisibilityColumnsFromCookie($this->cookieStore->read($request, $tableIdentifier));
        $table->setRows($logs);

        $response = $this->render("logs/index.html.twig", ["table" => $table]);

        return $this->cookieStore->write($response, $tableIdentifier, $table->visibleColumns());
    }
}
