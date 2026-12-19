<?php

namespace App\EndOfLife\Controller;

use App\AppController;
use App\Components\Datatable\TableState;
use App\EndOfLife\Table\EolTable;
use App\Entity\OsVersionSupport;
use App\Repository\OsVersionSupport\OsVersionSupportRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class EndOfLifeController extends AppController
{
    public function __construct(
        private readonly OsVersionSupportRepository $osVersionSupportRepository
    )
    {
    }

    #[Route("/os-versions", name: "os-versions")]
    public function osVersions(Request $request): Response
    {
        /** @var list<OsVersionSupport> $rows */
        $rows = $this->osVersionSupportRepository->findBy([], ['osId' => 'ASC', 'releaseDate' => 'DESC']);
        return $this->render("osVersion/osVersion.html.twig", ["table" => new EolTable($rows, TableState::fromRequest($request))]);
    }
}
