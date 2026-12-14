<?php

declare(strict_types=1);

namespace App\Device\Controller;

use App\Account\Enum\UserRole;
use App\Device\Form\DeviceType;
use App\Device\Service\DeviceService;
use App\Device\Table\DeviceResourcesTable;
use App\Device\Table\DevicesTable;
use App\Entity\Device;
use App\Repository\Device\DeviceRepository;
use App\Repository\Device\DeviceResourcesUpdatesByIdSpecification;
use App\Ssh\SshConnection;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Webmozart\Assert\Assert;

class DeviceController extends AbstractController
{
    public const CSRF_UPDATE = 'device-update-frontend-';
    public const CSRF_UPGRADE = 'device-upgrade-';
    public const CSRF_UPGRADE_STATUS = 'device-upgrade-status-';
    public const CSRF_TEST_CONNECTION = 'test-connection';
    public const CSRF_DELETE = 'delete-device-';


    public function __construct(
        private DeviceRepository       $deviceRepository,
        private EntityManagerInterface $entityManager,
        private readonly SshConnection $sshConnection,
        private DeviceService          $deviceService,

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

    #[Route('/device-resources', name: 'device_resources')]
    public function deviceResources(): Response
    {
        /** @var list<Device> $devices */
        $devices = $this->deviceRepository->findAll();

        return $this->render('device/deviceResources.html.twig', ["devicesTable" => new DeviceResourcesTable($devices)]);
    }

    #[Route('/device/new', name: 'device_new', methods: ["GET", "POST"])]
    public function addDevice(Request $request): Response
    {
        return $this->buildForm($request, new Device("", "", "", 22));
    }

    #[Route('/device/update/{id}', name: 'device_edit', methods: ["GET", "POST"])]
    public function deviceUpdate(Request $request, string $id): Response
    {
        $device = $this->deviceRepository->findOneById($id);

        if ($device === null) {
            $this->addFlash('error', 'Gerät wurde nicht gefunden.');
            return $this->redirectToRoute('devices');
        }

        return $this->buildForm($request, $device, false);
    }

    #[Route('/device/testConnection', name: 'device_testConnection', methods: ["POST"])]
    public function deviceTestConnection(Request $request): JsonResponse
    {
        $token = $request->headers->get('X-CSRF-Token');
        $ssh = null;
        if (!$this->isCsrfTokenValid(self::CSRF_TEST_CONNECTION, $token)) {
            return new JsonResponse('Invalid CSRF token', Response::HTTP_FORBIDDEN);
        }
        try {
            $body = json_decode($request->getContent(), true);
            $ssh = $this->sshConnection->connection($body["device_host"], $body["device_username"], (int)$body["device_port"]);
            $connected = $ssh->isConnected();

            return new JsonResponse($connected ? 'Connection successfully established' : 'Error in connection', $connected ? Response::HTTP_OK : Response::HTTP_FORBIDDEN);
        } catch (Exception $e) {
            return new JsonResponse('Error in connection', Response::HTTP_FORBIDDEN);
        } finally {
            $ssh?->disconnect();
        }

    }

    #[Route('/device/remove/{id}', name: 'device_remove', methods: ["POST"])]
    public function deviceRemove(Request $request, string $id): JsonResponse
    {
        $token = $request->headers->get('X-CSRF-Token');

        if (!$this->isCsrfTokenValid(self::CSRF_DELETE . $id, $token)) {
            return new JsonResponse('Invalid CSRF token', Response::HTTP_FORBIDDEN);
        }

        $device = $this->deviceRepository->findOneById($id);
        if ($device === null) {
            $this->addFlash('error', 'Gerät wurde nicht gefunden.');
            return new JsonResponse("Device not found", Response::HTTP_NOT_FOUND);
        }
        $this->entityManager->remove($device);
        $this->entityManager->flush();
        $this->addFlash('success', 'Gerät wurde erfolgreich gelöscht.');

        return new JsonResponse("Device deleted successfully", Response::HTTP_OK);
    }

    #[Route('/device/details/{id}', name: 'device_details', methods: ["GET"])]
    public function deviceDetails(Request $request, string $id): Response
    {
        $device = $this->deviceRepository->findOneBySpecification(new DeviceResourcesUpdatesByIdSpecification($id));
        if ($device === null) {
            $this->addFlash('error', 'Gerät wurde nicht gefunden.');

            return $this->redirectToRoute('devices');
        }

        return $this->render('device/deviceDetails.html.twig', ["device" => $device]);
    }

    #[IsGranted(UserRole::Admin->value)]
    #[Route('/device/update-device/{id}', name: 'device_update_frontend', methods: ["POST"])]
    public function deviceUpdateFrontend(Request $request, string $id): Response
    {
        /** @var string|null $token */
        $token = $request->request->get('_token');

        if (!$token || !$this->isCsrfTokenValid(self::CSRF_UPDATE . $id, $token)) {
            return new JsonResponse('Invalid CSRF token', Response::HTTP_FORBIDDEN);
        }

        $device = $this->deviceRepository->findOneBySpecification(new DeviceResourcesUpdatesByIdSpecification($id));
        if ($device === null) {
            $this->addFlash('error', 'Gerät wurde nicht gefunden.');

            return $this->redirectToRoute('devices');
        }

        if ($device->getUpgradeStartedAt() !== null) {
            $this->addFlash('error', 'Upgrade läuft, bitte später erneut versuchen.');
            return $this->redirectToRoute('device_details', ["id" => $device->getId()]);
        }

        $this->deviceService->refreshPackageListsForDevice(new BufferedOutput(), $device);
        $this->deviceService->refreshDeviceResource(new BufferedOutput(), [$device]);
        $this->addFlash("success", "Daten wurden erfolgreich aktualisiert");
        return $this->redirectToRoute('device_details', ["id" => $device->getId()]);
    }

    #[IsGranted(UserRole::Admin->value)]
    #[Route('/device/upgrade/{id}', name: 'device_upgrade', methods: ["POST"])]
    public function deviceUpgrade(Request $request, string $id): Response
    {
        $token = $request->headers->get('X-CSRF-Token');

        Assert::string($token);

        if (!$this->isCsrfTokenValid(self::CSRF_UPGRADE . $id, $token)) {
            return new JsonResponse('Invalid CSRF token', Response::HTTP_FORBIDDEN);
        }

        $device = $this->deviceRepository->findOneBySpecification(new DeviceResourcesUpdatesByIdSpecification($id));
        if ($device === null) {
            $this->addFlash('error', 'Gerät wurde nicht gefunden.');

            return $this->redirectToRoute('devices');
        }

        if ($device->getUpgradeStartedAt() !== null) {
            $this->addFlash('error', 'Upgrade läuft, bitte später erneut versuchen.');
            return $this->redirectToRoute('device_details', ["id" => $device->getId()]);
        }

        $success = $this->deviceService->startDeviceInstall($device) === 0;

        $this->addFlash($success ? "success" : "error", $success ? "Upgrade Prozess wurde erfolgreich angestoßen" : "Es ist ein Fehler beim Starten des UpgradeProzess aufgetreten");

        return $this->redirectToRoute('device_details', ["id" => $device->getId()]);
    }

    #[Route('/device/refresh-update-status/{id}', name: 'device_upgrade_status', methods: ["POST"])]
    public function deviceUpgradeStatus(Request $request, string $id): Response
    {
        /** @var string|null $token */
        $token = $request->request->get('_token');

        if (!$token || !$this->isCsrfTokenValid(self::CSRF_UPGRADE_STATUS . $id, $token)) {
            return new JsonResponse('Invalid CSRF token', Response::HTTP_FORBIDDEN);
        }

        $device = $this->deviceRepository->findOneBySpecification(new DeviceResourcesUpdatesByIdSpecification($id));
        if ($device === null) {
            $this->addFlash('error', 'Gerät wurde nicht gefunden.');

            return $this->redirectToRoute('devices');
        }

        $success = $this->deviceService->checkDeviceUpdateFinished($device) === 0;

        $this->addFlash($success ? "success" : "error", $success ? "Upgrade Prozess erfolgreich aktualisiert" : "Es ist ein Fehler bei der Ausführung des UpgradeProzess aufgetreten");

        return $this->redirectToRoute('device_details', ["id" => $device->getId()]);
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
