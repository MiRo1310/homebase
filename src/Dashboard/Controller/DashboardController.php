<?php

declare(strict_types=1);

namespace App\Dashboard\Controller;

use App\Device\Table\DeviceResourcesTable;
use App\Entity\Device;
use App\Repository\Device\DeviceRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    public function __construct(
        private DeviceRepository $deviceRepository
    )
    {
    }

    #[Route('/', name: 'dashboard')]
    public function index(): Response
    {
        /** @var list<Device> $devices */
        $devices = $this->deviceRepository->findAll();

        return $this->render('dashboard/dashboard.html.twig', ["devicesTable" => new DeviceResourcesTable($devices)]);
    }
}
