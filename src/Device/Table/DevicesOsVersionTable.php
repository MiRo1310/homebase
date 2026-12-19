<?php

namespace App\Device\Table;

use App\Components\Datatable\Column;
use App\Components\Datatable\NavigationIconColumn;
use App\Components\Datatable\TextColumn;
use App\EndOfLife\DeviceStatus;
use App\Entity\Device;

class DevicesOsVersionTable extends AbstractDeviceTable
{
    /**
     * @return Column<Device>[]
     */
    public function columns(): array
    {
        return [
            new NavigationIconColumn(value: fn(Device $d) => $d->getId(), params: fn(Device $d) => ["id" => $d->getId()], route: "device_details"),
            new TextColumn("Name", fn(Device $d) => $d->getName(), key: "name"),
            ...$this->sharedColumns($this->deviceStatuses),
            new TextColumn("Os", fn(Device $d) => $d->getResource()?->getOsId(), key: "os"),
            new TextColumn("Installiert", fn(Device $d) => $this->getVersionsForDevice($d, $this->deviceStatuses)?->current?->getName(), key: "currentOs"),
            new TextColumn("Installiert Name", fn(Device $d) => $this->getVersionsForDevice($d, $this->deviceStatuses)?->current?->getCodeName(), key: "currentCodeName"),
            new TextColumn("Neuste", fn(Device $d) => $this->getVersionsForDevice($d, $this->deviceStatuses)?->latest?->getName(), key: "latestOs"),
            new TextColumn("Neuster Name", fn(Device $d) => $this->getVersionsForDevice($d, $this->deviceStatuses)?->latest?->getCodeName(), key: "latestCodeName"),
            new TextColumn("Neuste LTS", fn(Device $d) => $this->getVersionsForDevice($d, $this->deviceStatuses)?->lts?->getName(), key: "osLts"),
            new TextColumn("Neuster LTS Name", fn(Device $d) => $this->getVersionsForDevice($d, $this->deviceStatuses)?->lts?->getCodeName(), key: "codeNameLts"),
        ];
    }

    public function tableHeader(): string|null
    {
        return "Geräte OS Versionen";
    }

    /**
     * @param Device $device
     * @param array<string, DeviceStatus> $deviceStatuses
     * @return DeviceStatus|null
     */
    public function getVersionsForDevice(Device $device, array $deviceStatuses): DeviceStatus|null
    {
        return $deviceStatuses[$device->getName()];
    }
}
