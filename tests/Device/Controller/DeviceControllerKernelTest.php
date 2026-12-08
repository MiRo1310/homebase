<?php

namespace App\Tests\Device\Controller;

use App\Entity\Device;
use App\Tests\Helper\KernelTestCase;


class DeviceControllerKernelTest extends KernelTestCase
{
    public function testDetailsShowsDeviceWithoutUpdates(): void
    {
        $entityManger = $this->entityManger();
        $device = new Device("Test Device" . (random_int(1, 1000000)), "123.123.123.123", "testuser", 22);
        $entityManger->persist($device);
        $entityManger->flush();

        $client = $this->client();
        $client->catchExceptions(false); // TODO: nur zum Debuggen der CI-500, danach wieder entfernen
        $client->request('GET', "/device/details/" . $device->getId());

        $response = $client->getResponse();
        static::assertSame(200, $response->getStatusCode());
        self::assertSelectorTextContains('[data-test-attribute="device_detail_title"]', $device->getName());
    }

    public function testDetailsWithUnknownIdShowsListWithFlash(): void
    {
        $client = $this->client();
        $client->catchExceptions(false); // TODO: nur zum Debuggen der CI-500, danach wieder entfernen
        $client->request('GET', '/device/details/999999');

        $response = $client->getResponse();
        static::assertSame(302, $response->getStatusCode());
        $crawler = $client->followRedirect();
        $props = $crawler->filter('[data-vue-component="Notifications"]')->attr('data-vue-props');
        $data = json_decode((string)$props, true);

        static::assertContains('Gerät wurde nicht gefunden.', $data['messages']['error'] ?? []);
    }
}
