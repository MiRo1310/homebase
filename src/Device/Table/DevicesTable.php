<?php

namespace App\Device\Table;

use App\Components\Datatable\Columns\BadgeColumn;
use App\Components\Datatable\Columns\Column;
use App\Components\Datatable\Columns\DateColumn;
use App\Components\Datatable\Columns\DeleteIconColumn;
use App\Components\Datatable\Columns\DynamicTextColumn;
use App\Components\Datatable\Columns\IconButtonColumn;
use App\Components\Datatable\Columns\NavigationIconColumn;
use App\Components\Datatable\Columns\TextColumn;
use App\Components\Datatable\TableState;
use App\Components\Datatable\Types\TextObject;
use App\Device\Service\DeviceService;
use App\Entity\Device;
use App\Entity\OsVersionSupport;
use App\Enum\ColorType;

class DevicesTable extends AbstractDeviceTable
{
    public function __construct(TableState $tableState, array $deviceStatuses, private string $label)
    {
        parent::__construct($tableState, $deviceStatuses);
    }

    /**
     * @return Column<Device>[]
     */
    public function columns(): array
    {
        return [
            new NavigationIconColumn(value: fn(Device $d) => $d->getId(), params: fn(Device $d) => ["id" => $d->getId()], route: "device_details"),
            new TextColumn("Name", fn(Device $d) => $d->getName(), key: "name"),
            new TextColumn("Host", fn(Device $d) => $d->getHost(), key: "host"),
            new TextColumn("Port", fn(Device $d) => $d->getPort(), key: "port"),
            new TextColumn("Benutzername", fn(Device $d) => $d->getUsername(), key: "username"),
            new TextColumn("Ssh", fn(Device $d) => DeviceService::getSshConnectionLink($d), key: "ssh"),
            ...$this->sharedColumns($this->deviceStatuses),
            new BadgeColumn("", fn(Device $d) => $d->getUpgradeStartedAt(), ColorType::Green, "Wird aktualisiert", true),
            new DateColumn("Upgrade gestartet am", fn(Device $d) => $d->getUpgradeStartedAt(), key: "upgradeStartedAt"),
            new DynamicTextColumn("Aktuelle Os Version", fn(Device $d) => $this->getNewTextObject($d), key: "currentOs"),
            new TextColumn("Node version", fn(Device $d) => $d->getResource()?->getNodeVersion() ?? "-", key: "nodeVersion"),
            new DateColumn("Erstellt am", fn(Device $d) => $d->getCreatedAt(), key: "createdAt"),
            new DateColumn("Aktualisiert am", fn(Device $d) => $d->getUpdatedAt(), key: "updatedAt"),
            new IconButtonColumn("", fn(Device $d) => $d->getId(), "pencil", "device_edit", fn(Device $d) => ["id" => $d->getId()]),
            new DeleteIconColumn(value: fn(Device $d) => $d->getId(), params: fn(Device $d) => ["id" => $d->getId()], route: "device_remove")
        ];
    }

    public function tableHeader(): string|null
    {
        return $this->label;
    }

    private function getNewTextObject(Device $device): TextObject
    {
        $versions = $device->getVersions($this->deviceStatuses);
        return new TextObject($versions?->current ? $this->getLabelForVersion($versions->current) : "", $device->getVersionClass($this->deviceStatuses));
    }

    private function getLabelForVersion(OsVersionSupport $version): string
    {
        return $version->getCodeName() . " ( " . $version->getName() . " ) -- EOL ->" . $version->getEolFrom()?->format("d.m.y");
    }
}
