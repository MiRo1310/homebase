<?php

namespace App\Tests\Helper;

use App\Account\Enum\UserRole;
use App\Entity\Device;
use App\Entity\DeviceResource;
use App\Entity\DeviceUpdate;
use App\Entity\User;

trait EntityFactoryTrait
{
    abstract protected function entityManger(): object;

    /**
     * @param Device $device
     * @param float|null $cpuUsage
     * @return DeviceResource
     */
    public function addNewDeviceResource(Device $device, ?float $cpuUsage = 0.12): DeviceResource
    {
        $resource = new DeviceResource($device);
        $resource->setOsVersion("123");
        $resource->setOsName("Test");
        $resource->setOsPrettyName("Pretty test name");
        $resource->setCpuUsagePercent($cpuUsage);
        $resource->setCores(12);
        $resource->setOneBlocks(12);
        $resource->setDiskUsed(50);
        $resource->setDiskAvailable(50);
        $resource->setDiskCapacity("500000");
        $resource->setMountedOn("/");
        $resource->setFilesystem("/");
        $resource->setUptimeSeconds(1000);

        $this->persistAndFlush($resource);

        return $resource;
    }

    public function addNewDevice(?bool $upgradeStarted = false): Device
    {
        $device = new Device("Test Device" . (random_int(1, 1000000)), "123.123.123.123", "testuser", 22);
        if ($upgradeStarted) {
            $device->upgradeStarted();
        }
        $update = new DeviceUpdate($device);
        $update->setName("name");
        $update->setOrigin("origin");
        $update->setNewVersion("newVersion");

        $device->getUpdates()->add($update);

        $this->persistAndFlush($device, false);
        $this->persistAndFlush($update);
        return $device;
    }

    /**
     * @param class-string $entity
     */
    public function clearResources(string $entity): void
    {
        $this->entityManger()
            ->createQuery("DELETE FROM {$entity} r")
            ->execute();
    }

    public function persistAndFlush(object $object, ?bool $flush = true)
    {
        $entityManger = $this->entityManger();
        $entityManger->persist($object);
        if ($flush) {
            $entityManger->flush();
        }
    }

    public function addNewAdminUser(): User
    {
        $user = new User('admin@test.local');
        $user->setRoles([UserRole::Admin->value, UserRole::User->value]);
        $user->setHashedPassword('egal');
        $this->persistAndFlush($user);
        return $user;
    }
}
