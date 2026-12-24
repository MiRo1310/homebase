<?php

namespace App\EndOfLife\Controller;

use App\AppController;
use App\Components\Datatable\TableState;
use App\EndOfLife\Table\EolTable;
use App\Entity\Device;
use App\Entity\OsVersionSupport;
use App\Repository\DeviceResource\DeviceResourceRepository;
use App\Repository\OsVersionSupport\OsVersionSupportRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class EndOfLifeController extends AppController
{
    public function __construct(
        private readonly OsVersionSupportRepository $osVersionSupportRepository,
        private readonly DeviceResourceRepository   $deviceResourceRepository
    )
    {
    }

    #[Route("/os-versions", name: "os-versions")]
    public function osVersions(Request $request): Response
    {
        $distributions = $this->deviceResourceRepository->findDistinctOsIds();
        /** @var array<string, list<Device>> $tables */
        $tables = [];
        $state = TableState::fromRequest($request);

        /** @var list<OsVersionSupport> $rows */
        $rows = $this->osVersionSupportRepository->findBy([], ['osId' => 'ASC', 'releaseDate' => 'DESC']);
        foreach ($distributions as $distribution) {
            $filteredRows = array_values(array_filter($rows, fn(OsVersionSupport $support) => $support->getOsId() === $distribution));
            $table = new EolTable(
                $state,
                label: ucfirst($distribution) . " - Distribution",
                distribution: $distribution
            );
            $table->setRows($filteredRows);

            $tables[$distribution] = $table;
        }

        return $this->render("osVersion/osVersion.html.twig", ["tables" => $tables]);
    }
}
