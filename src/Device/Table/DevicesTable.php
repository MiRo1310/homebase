<?php

namespace App\Device\Table;

use App\Components\Datatable\BadgeColumn;
use App\Components\Datatable\Column;
use App\Components\Datatable\DeleteIconColumn;
use App\Components\Datatable\IconButtonColumn;
use App\Components\Datatable\NavigationIconColumn;
use App\Components\Datatable\Table;
use App\Components\Datatable\TextColumn;
use App\Device\Service\DeviceService;
use App\Entity\Device;
use App\Enum\ColorType;

/** @extends Table<Device> */
class DevicesTable extends Table
{
    /**
     * @return Column<Device>[]
     */
    public function columns(): array
    {
        return [
            new NavigationIconColumn(value: fn(Device $d) => $d->getId(), params: fn(Device $d) => ["id" => $d->getId()], route: "device_details"),
            new TextColumn("Name", fn(Device $d) => $d->getName()),
            new TextColumn("Host", fn(Device $d) => $d->getHost()),
            new TextColumn("Port", fn(Device $d) => $d->getPort()),
            new TextColumn("Benutzername", fn(Device $d) => $d->getUsername()),
            new TextColumn("Ssh", fn(Device $d) => DeviceService::getSshConnectionLink($d)),
            new TextColumn("Erstellt am", fn(Device $d) => $d->getCreatedAt()),
            new TextColumn("Aktualisiert am", fn(Device $d) => $d->getUpdatedAt()),
            new BadgeColumn("", fn(Device $d) => $d->getUpgradeStartedAt(), ColorType::Green, "Wird aktualisiert"),
            new TextColumn("Upgrade gestartet am", fn(Device $d) => $d->getUpgradeStartedAt()),
            new IconButtonColumn("", fn(Device $d) => $d->getId(), "pencil", "device_edit", fn(Device $d) => ["id" => $d->getId()]),
            new DeleteIconColumn(value: fn(Device $d) => $d->getId(), params: fn(Device $d) => ["id" => $d->getId()], route: "device_remove")
        ];
    }

    public function tableHeader(): string|null
    {
        return "Geräteliste";
    }
}
