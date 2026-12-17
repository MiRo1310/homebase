<?php

namespace App\Tests\Device\Repository;

use App\Entity\DeviceResource;
use App\Repository\DeviceResource\DeviceResourceRepository;
use App\Tests\Helper\KernelTestCase;

class DeviceResourceRepositoryTest extends KernelTestCase
{
    public function testResourceRepositoryAvgCpuReturnsForResourcesWithCpuUsage(): void
    {
        $repository = $this->get(DeviceResourceRepository::class);
        $this->addThreeDeviceAndResource(0.30, 0.70, 0.50);

        static::assertSame(0.50, $repository->cpuAverage());
    }

    public function testResourceRepositoryAvgCpuReturnsForResourcesWithCpuUsageAndOneWithNull(): void

    {
        $repository = $this->get(DeviceResourceRepository::class);
        $this->addThreeDeviceAndResource(0.30, 0.70, null);

        static::assertSame(0.50, $repository->cpuAverage());
    }

    public function testResourceRepositoryReturnsNullWhenAllCpuUsagesAreNull(): void
    {
        $repository = $this->get(DeviceResourceRepository::class);
        $this->addThreeDeviceAndResource(null, null, null);

        static::assertSame(null, $repository->cpuAverage());
    }

    /**
     * @param float|null $val1
     * @param float|null $val2
     * @param float|null $val3
     * @return void
     */
    private function addThreeDeviceAndResource(float|null $val1, float|null $val2, float|null $val3)
    {
        $this->clearResources(DeviceResource::class);
        $device1 = $this->addNewDevice();
        $device2 = $this->addNewDevice();
        $device3 = $this->addNewDevice();
        $resource1 = $this->addNewDeviceResource($device1, cpuUsage: $val1);
        $resource2 = $this->addNewDeviceResource($device2, cpuUsage: $val2);
        $resource3 = $this->addNewDeviceResource($device3, cpuUsage: $val3);

        $this->persistAndFlush($device1, false);
        $this->persistAndFlush($device2, false);
        $this->persistAndFlush($device3, false);
        $this->persistAndFlush($resource1, false);
        $this->persistAndFlush($resource2, false);
        $this->persistAndFlush($resource3);
    }
}
