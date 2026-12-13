<?php

namespace App\Tests\Device\Controller;

use App\Tests\Helper\KernelTestCase;


class DeviceControllerKernelTest extends KernelTestCase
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

}
