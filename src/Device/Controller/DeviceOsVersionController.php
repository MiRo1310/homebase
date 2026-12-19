<?php

namespace App\Device\Controller;

use App\AppController;
use App\Components\Datatable\TableState;
use App\Device\Table\DevicesOsVersionTable;
use App\EndOfLife\Service\EndOfLifeClientService;
use App\Entity\Device;
use App\Repository\Device\DeviceRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DeviceOsVersionController extends AppController
{
    public function __construct(
        private readonly EndOfLifeClientService $endOfLifeClientService,
        private readonly DeviceRepository       $deviceRepository
    )
    {
    }

    #[Route("/device-os-versions", name: "device-os-versions")]
    function deviceOsVersion(Request $request): Response
    {
        /** @var list<Device> $devices */
        $devices = $this->deviceRepository->findAll();

        $table = new DevicesOsVersionTable($devices, TableState::fromRequest($request), $this->endOfLifeClientService->statusForDevices($devices));

        return $this->render("device/deviceOsVersion.html.twig", ["table" => $table]);
    }
}
