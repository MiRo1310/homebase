<?php

declare(strict_types=1);

namespace App\Device\Controller;

use App\Device\Table\DeviceResourcesTable;
use App\Device\Table\DevicesTable;
use App\Entity\Device;
use App\Repository\Device\DeviceRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DeviceController extends AbstractController
{
    public function __construct(
        private DeviceRepository $deviceRepository
    )
    {
    }

    #[Route('/devices', name: 'devices')]
    public function devices(): Response
    {
        /** @var list<Device> $devices */
        $devices = $this->deviceRepository->findAll();

        return $this->render('device/devices.html.twig', ["devicesTable" => new DevicesTable($devices)]);
    }

    #[Route('/device-ressourcen', name: 'device_ressourcen')]
    public function deviceRessource(): Response
    {
        /** @var list<Device> $devices */
        $devices = $this->deviceRepository->findAll();

        return $this->render('device/deviceRessources.html.twig', ["devicesTable" => new DeviceResourcesTable($devices)]);
    }
}
