<?php

namespace App\Device\Table;

use App\Components\Datatable\Columns\Column;
use App\Components\Datatable\Columns\DynamicTextColumn;
use App\Components\Datatable\Columns\NavigationIconColumn;
use App\Components\Datatable\Columns\TextColumn;
use App\Components\Datatable\TableState;
use App\Components\Datatable\Types\TextObject;
use App\EndOfLife\DeviceStatus;
use App\Entity\Device;

class DevicesOsVersionTable extends AbstractDeviceTable
{
    public function __construct(array $rows, TableState $tableState, array $deviceStatuses, private readonly string $label, private readonly string $distribution)
    {
        parent::__construct($rows, $tableState, $deviceStatuses);
    }


    /**
     * @return Column<Device>[]
     */
    public function columns(): array
    {
        $columns = [
            new NavigationIconColumn(value: fn(Device $d) => $d->getId(), params: fn(Device $d) => ["id" => $d->getId()], route: "device_details"),
            new TextColumn("Name", fn(Device $d) => $d->getName(), key: "name"),
            ...$this->sharedColumns($this->deviceStatuses),
            new TextColumn("Os", fn(Device $d) => $d->getResource()?->getOsId(), key: "os"),
            new DynamicTextColumn("Installiert", fn(Device $d) => $this->getTextObject($d), key: "currentOs"),
            new TextColumn("Installiert Name", fn(Device $d) => $this->getVersionsForDevice($d, $this->deviceStatuses)?->current?->getCodeName(), key: "currentCodeName"),
            new TextColumn("Neuste", fn(Device $d) => $this->getVersionsForDevice($d, $this->deviceStatuses)?->latest?->getName(), key: "latestOs"),
            new TextColumn("Neuster Name", fn(Device $d) => $this->getVersionsForDevice($d, $this->deviceStatuses)?->latest?->getCodeName(), key: "latestCodeName"),
        ];

        if ($this->distribution !== 'debian') {
            $columns = array_merge($columns, [
                new TextColumn("Neuste LTS", fn(Device $d) => $this->getVersionsForDevice($d, $this->deviceStatuses)?->lts?->getName(), key: "osLts"),
                new TextColumn("Neuster LTS Name", fn(Device $d) => $this->getVersionsForDevice($d, $this->deviceStatuses)?->lts?->getCodeName(), key: "codeNameLts")]);
        }
        return $columns;
    }

    public function getTextObject(Device $device): TextObject
    {
        $versions = $device->getVersions($this->deviceStatuses);
        return new TextObject($versions?->current?->getName(), $device->getVersionClass($this->deviceStatuses));
    }

    public function tableHeader(): string|null
    {
        return $this->label;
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
