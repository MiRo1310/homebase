<?php

namespace App\Device\Table;

use App\Components\Datatable\Columns\BadgeColumn;
use App\Components\Datatable\Columns\BoolColumn;
use App\Components\Datatable\Columns\Column;
use App\Components\Datatable\Columns\DynamicBadgeColumn;
use App\Components\Datatable\Table;
use App\Components\Datatable\TableState;
use App\Components\Datatable\Types\Badge;
use App\Device\Enum\UpdateType;
use App\EndOfLife\DeviceStatus;
use App\Entity\Device;
use App\Enum\ColorType;

/** @extends Table<Device> */
abstract class AbstractDeviceTable extends Table
{

    /**
     * @param TableState $tableState
     * @param array<string, DeviceStatus> $deviceStatuses
     */
    public function __construct(TableState $tableState, protected readonly array $deviceStatuses)
    {
        parent::__construct($tableState);
    }

    /**
     * @param Device $device
     * @param array<string, DeviceStatus> $deviceStatuses
     * @return Badge
     */
    protected function getBadge(Device $device, array $deviceStatuses): Badge
    {
        /** @var DeviceStatus|null $deviceStatus */
        $deviceStatus = $deviceStatuses[$device->getName()];
        $eol = $deviceStatus?->isEndOfLifeExpired() ?? false;
        $expiredSoon = $deviceStatus?->willExpiredSoon() ?? false;
        $date = $deviceStatus?->current?->getEolFrom() ?? null;
        return new Badge($eol ? "EndOfLife Expired " . $date?->format("d.m.y") : "EndOfLife " . $deviceStatus?->getRemainingDays() . " Tage verbleibend", $eol ? ColorType::Red : ColorType::Yellow, $eol || $expiredSoon);
    }

    /**
     * @param array<string, DeviceStatus> $deviceStatuses
     * @return Column<Device>[]
     */
    protected function sharedColumns(array $deviceStatuses): array
    {
        return [
            new BoolColumn("Aktiv", fn(Device $d) => $d->isActive(), key: "active"),
            new BoolColumn("Update erlaubt", fn(Device $d) => $d->isUpgradeAllowed(), key: "updateAllowed"),
            new BadgeColumn("Updates", fn(Device $d) => $d->getUpdateTypesCount()[UpdateType::Total->value], ColorType::Blue, "", key: "updates"),
            new BadgeColumn("Regulär", fn(Device $d) => $d->getUpdateTypesCount()[UpdateType::Regular->value], ColorType::Yellow, "", key: "regular"),
            new BadgeColumn("Sicherheit", fn(Device $d) => $d->getUpdateTypesCount()[UpdateType::Security->value], ColorType::Red, "", key: "security"),
            new DynamicBadgeColumn("Support", fn(Device $d) => $this->getBadge($d, $deviceStatuses), key: "support"),
        ];
    }
}
