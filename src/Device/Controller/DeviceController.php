<?php

declare(strict_types=1);

namespace App\Device\Controller;

use App\Device\Form\DeviceType;
use App\Device\Table\DeviceResourcesTable;
use App\Device\Table\DevicesTable;
use App\Entity\Device;
use App\Repository\Device\DeviceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Webmozart\Assert\Assert;

class DeviceController extends AbstractController
{
    public function __construct(
        private DeviceRepository       $deviceRepository,
        private EntityManagerInterface $entityManager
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

    #[Route('/device/new', name: 'device_new', methods: ["GET", "POST"])]
    public function addDevice(Request $request): Response
    {
        return $this->buildForm($request, new Device("", "", "", 22));
    }

    #[Route('/device/update/{id}', name: 'device_edit', methods: ["GET", "POST"])]
    public function updateDevice(Request $request, string $id): Response
    {
        $device = $this->deviceRepository->findOneById($id);

        if ($device === null) {
            $this->addFlash('error', 'Gerät wurde nicht gefunden.');
            return $this->redirectToRoute('devices');
        }

        return $this->buildForm($request, $device, false);
    }

    private function buildForm(Request $request, Device $device, bool $new = true): Response
    {
        $form = $this->createForm(DeviceType::class, $device);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            Assert::isInstanceOf($form->getData(), Device::class);
            if ($new) {
                $this->entityManager->persist($form->getData());
            }
            $this->entityManager->flush();

            $this->addFlash("success", $new ? "Gerät wurde hinzugefügt" : "Gerät erfolgreich aktualisiert");

            return $this->redirectToRoute("devices");
        }
        $title = $new ? "Neues Gerät hinzufügen" : "Gerät bearbeiten";

        return $this->render('device/deviceForm.html.twig', ['form' => $form, "title" => $title]);
    }
}
