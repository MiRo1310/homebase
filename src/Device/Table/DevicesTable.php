<?php

namespace App\Device\Table;

use App\Components\Datatable\BadgeColumn;
use App\Components\Datatable\BoolColumn;
use App\Components\Datatable\Column;
use App\Components\Datatable\DeleteIconColumn;
use App\Components\Datatable\IconButtonColumn;
use App\Components\Datatable\NavigationIconColumn;
use App\Components\Datatable\Table;
use App\Components\Datatable\TextColumn;
use App\Device\Enum\UpdateType;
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
            new TextColumn("Name", fn(Device $d) => $d->getName(), key: "name"),
            new BoolColumn("Aktiv", fn(Device $d) => $d->isActive(), key: "active"),
            new TextColumn("Host", fn(Device $d) => $d->getHost(), key: "host"),
            new TextColumn("Port", fn(Device $d) => $d->getPort(), key: "port"),
            new TextColumn("Benutzername", fn(Device $d) => $d->getUsername(), key: "username"),
            new TextColumn("Ssh", fn(Device $d) => DeviceService::getSshConnectionLink($d), key: "ssh"),
            new BadgeColumn("Updates - Total", fn(Device $d) => $d->getUpdateTypesCount()[UpdateType::Total->value], ColorType::Blue, "", key: "updatesTotal"),
            new BadgeColumn("- Reguläre", fn(Device $d) => $d->getUpdateTypesCount()[UpdateType::Regular->value], ColorType::Yellow, "", key: "updatesRegular"),
            new BadgeColumn("- Sicherheit", fn(Device $d) => $d->getUpdateTypesCount()[UpdateType::Security->value], ColorType::Red, "", key: "updatesSecurity"),
            new BadgeColumn("", fn(Device $d) => $d->getUpgradeStartedAt(), ColorType::Green, "Wird aktualisiert", true),
            new TextColumn("Upgrade gestartet am", fn(Device $d) => $d->getUpgradeStartedAt(), key: "upgradeStartedAt"),
            new TextColumn("Erstellt am", fn(Device $d) => $d->getCreatedAt(), key: "createdAt"),
            new TextColumn("Aktualisiert am", fn(Device $d) => $d->getUpdatedAt(), key: "updatedAt"),
            new IconButtonColumn("", fn(Device $d) => $d->getId(), "pencil", "device_edit", fn(Device $d) => ["id" => $d->getId()]),
            new DeleteIconColumn(value: fn(Device $d) => $d->getId(), params: fn(Device $d) => ["id" => $d->getId()], route: "device_remove")
        ];
    }

    public function tableHeader(): string|null
    {
        return "Geräteliste";
    }
}
