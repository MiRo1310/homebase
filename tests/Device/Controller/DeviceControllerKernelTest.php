<?php

namespace App\Tests\Device\Controller;

use App\Entity\Device;
use App\Entity\Ressource;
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

    public function testDetailsShowsEmptyRessourceHintWithoutMeasurement(): void
    {
        $device = $this->addNewDevice();

        $client = $this->client();
        $crawler = $client->request('GET', "/device/details/" . $device->getId());

        $response = $client->getResponse();
        $card = $crawler->filter('[data-test-attribute="device_detail_ressource"]');

        static::assertSame(200, $response->getStatusCode());
        static::assertSame(1, count($card));
        static::assertStringContainsString("Noch keine Messung vorhanden.", $card->text());
    }

    public function testDetailsShowsRessourceWithMeasurement(): void
    {
        $device = $this->addNewDevice();
        $this->setRessource($device);

        $client = $this->client();

        $crawler = $client->request('GET', "/device/details/" . $device->getId());

        $response = $client->getResponse();
        static::assertSame(200, $response->getStatusCode());
        $card = $crawler->filter('[data-test-attribute="device_detail_ressource"]');
        static::assertSame(1, count($card));
        static::assertStringNotContainsString("Noch keine Messung vorhanden.", $card->text());
    }

    private function addNewDevice(): Device
    {
        $entityManger = $this->entityManger();
        $device = new Device("Test Device" . (random_int(1, 1000000)), "123.123.123.123", "testuser", 22);

        $entityManger->persist($device);
        $entityManger->flush();

        return $device;
    }

    /**
     * @param Device $device
     * @return void
     * @throws \Doctrine\ORM\Exception\ORMException
     * @throws \Doctrine\ORM\OptimisticLockException
     */
    public function setRessource(Device $device): void
    {
        $ressource = new Ressource($device);
        $ressource->setOsVersion("123");
        $ressource->setOsName("Test");
        $ressource->setOsPrettyName("Pretty test name");
        $ressource->setCpuUsagePercent(12);
        $ressource->setCores(12);
        $ressource->setOneBlocks(12);
        $ressource->setDiskUsed(50);
        $ressource->setDiskAvailable(50);
        $ressource->setDiskCapacity("500000");
        $ressource->setMountedOn("/");
        $ressource->setFilesystem("/");
        $ressource->setUptimeSeconds(1000);

        $this->entityManger()->persist($ressource);
        $this->entityManger()->flush();
    }
}
