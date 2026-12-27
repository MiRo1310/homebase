<?php

declare(strict_types=1);

namespace App\Device\Controller;

use App\Account\Enum\UserRole;
use App\AppController;
use App\Components\Datatable\Enum\TableIdEnum;
use App\Components\Datatable\Service\TableCookieStore;
use App\Components\Datatable\TableState;
use App\Components\Datatable\TableUniqueIdentifier;
use App\Device\Form\DeviceType;
use App\Device\Service\DeviceService;
use App\Device\Table\DeviceResourcesTable;
use App\Device\Table\DevicesTable;
use App\EndOfLife\Service\EndOfLifeClientService;
use App\Entity\Device;
use App\Enum\ChannelType;
use App\Enum\LevelType;
use App\Log\Service\LogService;
use App\Repository\Device\DeviceRepository;
use App\Repository\Device\DeviceResourcesUpdatesByIdSpecification;
use App\Repository\DeviceResource\DeviceResourceRepository;
use App\Ssh\SshConnection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Webmozart\Assert\Assert;

class DeviceController extends AppController
{
    public const string CSRF_UPDATE = 'device-update-frontend-';
    public const string CSRF_UPGRADE = 'device-upgrade-';
    public const string CSRF_UPGRADE_STATUS = 'device-upgrade-status-';
    public const string CSRF_TEST_CONNECTION = 'test-connection';
    public const string CSRF_DELETE = 'delete-device-';
    public const string CSRF_ACTIVE_STATE = 'device-active-state-';


    public function __construct(
        private readonly DeviceRepository         $deviceRepository,
        private readonly EntityManagerInterface   $entityManager,
        private readonly SshConnection            $sshConnection,
        private readonly DeviceService            $deviceService,
        private readonly LogService               $logService,
        private readonly EndOfLifeClientService   $endOfLifeClientService,
        private readonly DeviceResourceRepository $deviceResourceRepository,
        private readonly TableCookieStore         $cookieStore

    )
    {
    }

    #[Route('/devices', name: 'devices')]
    public function devices(Request $request): Response
    {
        /** @var list<Device> $devices */
        $devices = $this->deviceRepository->findAll();
        $distributions = $this->deviceResourceRepository->findDistinctOsIds();
        /** @var array<string, DevicesTable> $tables */
        $tables = [];

        foreach ($distributions as $distribution) {
            $rows = $this->filterDevicesByDistribution($distribution, $devices);
            $table = new DevicesTable(
                TableState::fromRequest($request),
                $this->endOfLifeClientService->statusForDevices($devices),
                label: ucfirst($distribution) . " - Distribution"
            );
            $table->setRows($rows);
            $table->setVisibilityColumnsFromCookie($this->cookieStore->read($request, new TableUniqueIdentifier(TableIdEnum::Device, $distribution)));

            $tables[$distribution] = $table;
        }


        $response = $this->render('device/devices.html.twig', ["tables" => $tables]);
        foreach ($tables as $key => $table) {
            $this->cookieStore->write($response, new TableUniqueIdentifier(TableIdEnum::Device, $key), $table->visibleColumns());
        }
        return $response;
    }

    #[Route('/device-resources', name: 'device_resources')]
    public function deviceResources(Request $request): Response
    {
        /** @var list<Device> $devices */
        $devices = $this->deviceRepository->findAll();
        $distributions = $this->deviceResourceRepository->findDistinctOsIds();
        /** @var array<string, list<Device>> $tables */
        $tables = [];

        $state = TableState::fromRequest($request);

        foreach ($distributions as $distribution) {
            $rows = $this->filterDevicesByDistribution($distribution, $devices);
            $table = new DeviceResourcesTable(
                $state,
                label: ucfirst($distribution) . " - Distribution"
            );
            $table->setRows($rows);

            $tables[$distribution] = $table;
        }

        return $this->render('device/deviceResources.html.twig', ["tables" => $tables]);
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
        if (!$this->hasValidToken($request, self::CSRF_TEST_CONNECTION)) {
            return new JsonResponse('Invalid CSRF token', Response::HTTP_FORBIDDEN);
        }

        $ssh = null;

        try {
            $body = json_decode($request->getContent(), true);
            $ssh = $this->sshConnection->connection($body["device_host"], $body["device_username"], (int)$body["device_port"]);
            $connected = $ssh->isConnected();

            return new JsonResponse($connected ? 'Connection successfully established' : 'Error in connection', $connected ? Response::HTTP_OK : Response::HTTP_FORBIDDEN);
        } catch (\Throwable $e) {
            $this->logService->add(LevelType::Error, ChannelType::TestConnection, $e->getMessage(), null, null, $e);
            return new JsonResponse('Error in connection', Response::HTTP_FORBIDDEN);
        } finally {
            $ssh?->disconnect();
        }

    }

    #[Route('/device/remove/{id}', name: 'device_remove', methods: ["POST"])]
    public function deviceRemove(Request $request, string $id): JsonResponse
    {
        if (!$this->hasValidToken($request, self::CSRF_DELETE . $id)) {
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

        return $this->render('device/deviceDetails.html.twig', ["device" => $device, "sshConnection" => DeviceService::getSshConnectionLink($device)]);
    }

    #[IsGranted(UserRole::Admin->value)]
    #[Route('/device/update-device/{id}', name: 'device_update_frontend', methods: ["POST"])]
    public function deviceUpdateFrontend(Request $request, string $id): Response
    {
        $response = $this->findDeviceOrRedirect($id, $request, self::CSRF_UPDATE);

        if ($response["redirect"] !== null) {
            return $response["redirect"];
        }
        $device = $response["device"];

        if ($device->getUpgradeStartedAt() !== null) {
            $this->addFlash('error', 'Upgrade läuft, bitte später erneut versuchen.');
            return $this->redirectToRoute('device_details', ["id" => $device->getId()]);
        }

        $this->deviceService->refreshAndSyncAvailableUpdates($device);
        $this->deviceService->syncDeviceResourceUsage($device);
        $this->addFlash("success", "Daten wurden erfolgreich aktualisiert");
        return $this->redirectToRoute('device_details', ["id" => $device->getId()]);
    }


    #[IsGranted(UserRole::Admin->value)]
    #[Route('/device/upgrade/{id}', name: 'device_upgrade', methods: ["POST"])]
    public function deviceUpgrade(Request $request, string $id): Response
    {
        $response = $this->findDeviceOrRedirect($id, $request, self::CSRF_UPGRADE);

        if ($response["redirect"] !== null) {
            return $response["redirect"];
        }
        $device = $response["device"];

        if ($device->isUpgradeAllowed() === false) {
            $this->addFlash('warning', 'Upgrade läuft, bitte später erneut versuchen.');
            return $this->redirectToRoute('device_details', ["id" => $device->getId()]);
        }

        if ($device->getUpgradeStartedAt() !== null) {
            $this->addFlash('error', 'Upgrade läuft, bitte später erneut versuchen.');
            return $this->redirectToRoute('device_details', ["id" => $device->getId()]);
        }

        $success = $this->deviceService->upgradeDevice($device) === 0;

        $this->addFlash($success ? "success" : "error", $success ? "Upgrade Prozess wurde erfolgreich angestoßen" : "Es ist ein Fehler beim Starten des UpgradeProzess aufgetreten");

        return $this->redirectToRoute('device_details', ["id" => $device->getId()]);
    }

    #[Route('/device/refresh-update-status/{id}', name: 'device_upgrade_status', methods: ["POST"])]
    public function deviceUpgradeStatus(Request $request, string $id): Response
    {
        $response = $this->findDeviceOrRedirect($id, $request, self::CSRF_UPGRADE_STATUS);

        if ($response["redirect"] !== null) {
            return $response["redirect"];
        }
        $device = $response["device"];

        $success = $this->deviceService->checkDeviceUpdateFinished($device) === 0;

        $this->addFlash($success ? "success" : "error", $success ? "Upgrade Prozess erfolgreich aktualisiert" : "Es ist ein Fehler bei der Ausführung des UpgradeProzess aufgetreten");

        return $this->redirectToRoute('device_details', ["id" => $device->getId()]);
    }

    #[Route('/device/toggle-active/{id}', name: 'device_toggle_active', methods: ["POST"])]
    public function deviceToggleActive(Request $request, string $id): Response
    {
        $response = $this->findDeviceOrRedirect($id, $request, self::CSRF_ACTIVE_STATE, true);

        if ($response["redirect"] !== null) {
            return $response["redirect"];
        }
        $device = $response["device"];
        $newState = !$device->isActive();
        $device->setActive($newState);
        $this->entityManager->flush();

        $this->addFlash("success", $newState ? "Gerät wurde aktiviert" : "Gerät wurde deaktiviert");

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

            return $this->redirectToRoute('device_details', ["id" => $device->getId()]);
        }
        $title = $new ? "Neues Gerät hinzufügen" : "Gerät bearbeiten";

        return $this->render('device/deviceForm.html.twig', ['form' => $form, "title" => $title]);
    }

    /**
     * @param string $id
     * @param Request $request
     * @param string $token
     * @param bool $forInactiveDevice
     * @return array{device:null, redirect:RedirectResponse}|array{device:Device, redirect:null}
     */
    private function findDeviceOrRedirect(string $id, Request $request, string $token, bool $forInactiveDevice = false): array
    {
        if (!$this->hasValidToken($request, $token . $id)) {
            return ["redirect" => $this->redirectToRoute('device_details', ["id" => $id]), "device" => null];
        }

        $device = $this->deviceRepository->findOneBySpecification(new DeviceResourcesUpdatesByIdSpecification($id));
        if ($device === null) {
            $this->addFlash('error', 'Gerät wurde nicht gefunden.');

            return ["redirect" => $this->redirectToRoute('devices'), "device" => null];
        }
        if (!$forInactiveDevice) {
            $inactive = $this->handleInactiveDevice($device);
            if ($inactive !== null) {
                return ["redirect" => $this->redirectToRoute('devices'), "device" => null];
            }
        }

        return ["device" => $device, "redirect" => null];
    }

    private function handleInactiveDevice(Device $device): Response|null
    {
        if (!$device->isActive()) {
            $this->addFlash('error', 'Action kann nicht durchgeführt werden. Das Gerät ist nicht aktiv.');
            return $this->redirectToRoute('devices');
        }
        return null;
    }
}
