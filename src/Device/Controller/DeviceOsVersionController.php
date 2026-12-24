<?php

namespace App\Device\Controller;

use App\AppController;
use App\Components\Datatable\TableState;
use App\Device\Table\DevicesOsVersionTable;
use App\EndOfLife\Service\EndOfLifeClientService;
use App\Entity\Device;
use App\Repository\Device\DeviceRepository;
use App\Repository\DeviceResource\DeviceResourceRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DeviceOsVersionController extends AppController
{
    public function __construct(
        private readonly EndOfLifeClientService   $endOfLifeClientService,
        private readonly DeviceRepository         $deviceRepository,
        private readonly DeviceResourceRepository $deviceResourceRepository
    )
    {
    }

    #[Route("/device-os-versions", name: "device-os-versions")]
    function deviceOsVersion(Request $request): Response
    {
        /** @var list<Device> $devices */
        $devices = $this->deviceRepository->findAll();
        $distributions = $this->deviceResourceRepository->findDistinctOsIds();
        /** @var array<string, list<Device>> $tables */
        $tables = [];

        foreach ($distributions as $distribution) {
            $rows = $this->filterDevicesByDistribution($distribution, $devices);
            $table = new DevicesOsVersionTable(

                TableState::fromRequest($request),
                $this->endOfLifeClientService->statusForDevices($devices),
                label: ucfirst($distribution) . " - Distribution",
                distribution: $distribution
            );
            $table->setRows($rows);
            $tables[$distribution] = $table;
        }

        return $this->render("device/deviceOsVersion.html.twig", ["tables" => $tables]);
    }
}
