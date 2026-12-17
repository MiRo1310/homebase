<?php

namespace App\Tests\Device\Controller;

use App\Entity\Device;
use App\Ssh\SshConnection;
use App\Tests\Helper\KernelTestCase;
use Webmozart\Assert\Assert;


class DeviceControllerTest extends KernelTestCase
{
    public function testDetailsShowsDeviceWithoutUpdates(): void
    {
        $device = $this->addNewDevice();

        $client = $this->client();
        $client->request('GET', "/device/details/" . $device->getId());

        $response = $client->getResponse();
        static::assertSame(200, $response->getStatusCode());
        static::assertSelectorTextContains('[data-test-attribute="device_detail_title"]', $device->getName());
    }

    public function testDetailsWithUnknownIdShowsListWithFlash(): void
    {
        $client = $this->client();
        $client->request('GET', '/device/details/999999');

        $response = $client->getResponse();
        static::assertSame(302, $response->getStatusCode());
        $crawler = $client->followRedirect();
        $props = $crawler->filter('[data-vue-component="Notifications"]')->attr('data-vue-props');
        $data = json_decode((string)$props, true);

        static::assertContains('Gerät wurde nicht gefunden.', $data['messages']['error'] ?? []);
    }

    public function testDetailsShowsEmptyResourceHintWithoutMeasurement(): void
    {
        $device = $this->addNewDevice();

        $client = $this->client();
        $crawler = $client->request('GET', "/device/details/" . $device->getId());

        $response = $client->getResponse();
        $card = $crawler->filter('[data-test-attribute="device_detail_resource"]');

        static::assertSame(200, $response->getStatusCode());
        static::assertSame(1, count($card));
        static::assertStringContainsString("Noch keine Messung vorhanden.", $card->text());
    }

    public function testDetailsShowsResourceWithMeasurement(): void
    {
        $device = $this->addNewDevice();
        $this->addNewDeviceResource($device);

        $client = $this->client();

        $crawler = $client->request('GET', "/device/details/" . $device->getId());

        $response = $client->getResponse();
        static::assertSame(200, $response->getStatusCode());
        $card = $crawler->filter('[data-test-attribute="device_detail_resource"]');
        static::assertSame(1, count($card));
        static::assertStringNotContainsString("Noch keine Messung vorhanden.", $card->text());
    }

    public function testDetailsUpgradeStatusButtonIsClickableWhileUpgradeRuns(): void
    {
        $device = $this->addNewDevice(true);
        $device->setActive(true);
        $this->addNewDeviceResource($device);

        $client = $this->client();
        $client->loginUser($this->addNewAdminUser());

        $crawler = $client->request("GET", "/device/details/" . $device->getId());
        $form = $crawler->filter('form[method="post"][action="/device/refresh-update-status/' . $device->getId() . '"]');
        $btn = $crawler->filter('form[data-test-attribute="upgrade-status-btn"]');
        static::assertSame(1, count($form));
        static::assertSame(1, count($btn));
    }

    public function testUpgradeStatusRequiresAdmin(): void
    {
        $device = $this->addNewDevice(true);

        $this->addNewDeviceResource($device);

        $client = $this->client();
        $client->request("POST", "/device/refresh-update-status/" . $device->getId());

        static::assertSame(302, $client->getResponse()->getStatusCode());
    }

    public function testUpdateFrontendIsBlockedWhileUpgradeRuns(): void
    {
        $device = $this->addNewDevice(true);
        $this->addNewDeviceResource($device);

        $client = $this->client();
        // Sonst startet der Client den Kernel vor dem nächsten Request neu, und der Mock unten ist wieder weg
        $client->disableReboot();

        // Keine echte SSH-Verbindung: Der Test schlägt fehl, sobald connection() überhaupt aufgerufen wird
        $sshConnection = $this->createMock(SshConnection::class);
        $sshConnection->expects(static::never())->method('connection');
        static::getContainer()->set(SshConnection::class, $sshConnection);

        $client->loginUser($this->addNewAdminUser());
        $crawler = $client->request('GET', '/device/details/' . $device->getId());

        // Formular wie im Browser abschicken: der gültige CSRF-Token steckt im versteckten Feld _token.
        // Der Button ist disabled, das Formular selbst lässt sich trotzdem senden (wie aus einem zweiten, älteren Tab)
        $form = $crawler->filter('form[action="/device/update-device/' . $device->getId() . '"]')->form();
        $client->submit($form);

        static::assertResponseRedirects('/device/details/' . $device->getId());
        $crawler = $client->followRedirect();

        $props = $crawler->filter('[data-vue-component="Notifications"]')->attr('data-vue-props');
        $data = json_decode((string)$props, true);
        $errors = implode("\n", $data['messages']['error'] ?? []);

        static::assertStringContainsString('Upgrade läuft', $errors);
    }

    public function testUpgradeUnreachableDeviceShowsErrorFlash(): void
    {
        // Kein Upgrade aktiv, sonst würde der Start schon vor der SSH-Verbindung abgelehnt
        $device = $this->addNewDevice();
        $this->addNewDeviceResource($device);
        $upgradePath = '/device/upgrade/' . $device->getId();

        $client = $this->client();
        // Sonst startet der Client den Kernel vor dem nächsten Request neu, und der Mock unten ist wieder weg
        $client->disableReboot();

        // Gerät nicht erreichbar: connection() wirft, wie bei falscher IP oder ausgeschaltetem Gerät
        $sshConnection = $this->createStub(SshConnection::class);
        $sshConnection->method('connection')->willThrowException(new \RuntimeException('Connection refused'));
        static::getContainer()->set(SshConnection::class, $sshConnection);

        $client->loginUser($this->addNewAdminUser());
        $crawler = $client->request('GET', '/device/details/' . $device->getId());

        // Der Upgrade-Button ist kein Formular, sondern das Vue-ConfirmModal: Token aus dessen Props holen
        $token = null;
        foreach ($crawler->filter('[data-vue-component="ConfirmModal"]') as $node) {
            Assert::isInstanceOf($node, \DOMElement::class);
            $props = json_decode($node->getAttribute('data-vue-props'), true);
            if (($props['path'] ?? null) === $upgradePath) {
                $token = $props['token'];
            }
        }
        static::assertNotNull($token, 'ConfirmModal für das Upgrade nicht gefunden');

        // So schickt ConfirmModal.vue den Request: POST mit Token im Header X-CSRF-Token
        $client->request('POST', $upgradePath, server: ['HTTP_X_CSRF_TOKEN' => $token]);

        static::assertResponseRedirects('/device/details/' . $device->getId());
        $crawler = $client->followRedirect();

        $props = $crawler->filter('[data-vue-component="Notifications"]')->attr('data-vue-props');
        $data = json_decode((string)$props, true);
        $errors = implode("\n", $data['messages']['error'] ?? []);
        static::assertStringContainsString('Fehler beim Starten', $errors);

        // Flag frisch aus der DB laden. refresh($device) geht hier nicht: Nach den Requests ist der EntityManager
        // zurückgesetzt, $device ist dort nicht mehr "managed"
        $reloaded = $this->entityManger()->find(Device::class, $device->getId());
        static::assertNotNull($reloaded);
        static::assertNull($reloaded->getUpgradeStartedAt());
    }

}
