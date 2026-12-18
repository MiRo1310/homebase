<?php

namespace App\Device\Table;

use App\Components\Datatable\Badge;
use App\Components\Datatable\BadgeColumn;
use App\Components\Datatable\BoolColumn;
use App\Components\Datatable\Column;
use App\Components\Datatable\DeleteIconColumn;
use App\Components\Datatable\DynamicBadgeColumn;
use App\Components\Datatable\IconButtonColumn;
use App\Components\Datatable\NavigationIconColumn;
use App\Components\Datatable\Table;
use App\Components\Datatable\TableState;
use App\Components\Datatable\TextColumn;
use App\Device\Enum\UpdateType;
use App\Device\Service\DeviceService;
use App\EndOfLife\DeviceStatus;
use App\Entity\Device;
use App\Enum\ColorType;

/** @extends Table<Device> */
class DevicesTable extends Table
{
    /**
     * @param list<Device> $rows
     * @param TableState $tableState
     * @param array<string, DeviceStatus> $deviceStatuses
     */
    public function __construct(array $rows, TableState $tableState, private readonly array $deviceStatuses)
    {
        parent::__construct($rows, $tableState);
    }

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
            new DynamicBadgeColumn("Os EOL", fn(Device $d) => $this->getBadge($d), key: "osEol"),
            new TextColumn("Aktuelle Os Version", fn(Device $d) => $this->getVersionForDevice($d), key: "currentOs"),
            new TextColumn("Neuste Os Version", fn(Device $d) => $this->getVersionForDevice($d, false), key: "newestOs"),
            new TextColumn("Erstellt am", fn(Device $d) => $d->getCreatedAt(), key: "createdAt"),
            new TextColumn("Aktualisiert am", fn(Device $d) => $d->getUpdatedAt(), key: "updatedAt"),
            new IconButtonColumn("", fn(Device $d) => $d->getId(), "pencil", "device_edit", fn(Device $d) => ["id" => $d->getId()]),
            new DeleteIconColumn(value: fn(Device $d) => $d->getId(), params: fn(Device $d) => ["id" => $d->getId()], route: "device_remove")
        ];
    }

    private function getBadge(Device $device): Badge
    {
        /** @var DeviceStatus|null $deviceStatus */
        $deviceStatus = $this->deviceStatuses[$device->getName()];
        $eol = $deviceStatus?->isEndOfLifeExpired() ?? false;
        $expiredSoon = $deviceStatus?->willExpiredSoon() ?? false;
        $date = $deviceStatus?->current?->getEolFrom() ?? null;
        return new Badge($eol ? "EndOfLife Expired " . $date?->format("d.m.y") : "EndOfLife " . $deviceStatus?->getRemainingDays() . " Tage verbleibend", $eol ? ColorType::Red : ColorType::Yellow, $eol || $expiredSoon);
    }

    private function getVersionForDevice(Device $device, bool $current = true): string
    {
        /** @var DeviceStatus|null $deviceStatus */
        $deviceStatus = $this->deviceStatuses[$device->getName()];
        $version = $current ? $deviceStatus?->current : $deviceStatus?->newest;

        return $version ? $version->getCodeName() . " ( " . $version->getName() . " ) -- EOL ->" . $version->getEolFrom()?->format("d.m.y") : "";
    }

    public function tableHeader(): string|null
    {
        return "Geräteliste";
    }
}
