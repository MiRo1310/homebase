<?php

namespace App\Device\Table;

use App\Components\Datatable\Columns\Column;
use App\Components\Datatable\Columns\DateColumn;
use App\Components\Datatable\Columns\NavigationIconColumn;
use App\Components\Datatable\Columns\TextColumn;
use App\Components\Datatable\Columns\UsageBarColumn;
use App\Components\Datatable\Table;
use App\Components\Datatable\TableState;
use App\Entity\Device;

/** @extends Table<Device> */
class DeviceResourcesTable extends Table
{

    public function __construct(TableState $tableState, private readonly string $label)
    {
        parent::__construct($tableState);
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
            new TextColumn("Kerne", fn(Device $d) => $d->getResource()?->getCores(), key: "cores"),
            new UsageBarColumn("Cpu Usage", fn(Device $d) => ["total" => 100, "current" => ($d->getResource()?->getCpuUsagePercent() ?? 0)], key: "cpu"),
            new UsageBarColumn("RAM Usage", fn(Device $d) => ["total" => $d->getResource()?->getMemTotal(), "current" => $d->getResource()?->getMemUsed()], key: "ram"),
            new UsageBarColumn("Swap Usage", fn(Device $d) => ["total" => $d->getResource()?->getSwapTotal(), "current" => $d->getResource()?->getSwapUsed()], key: "swap"),
            new UsageBarColumn("Disk Usage", fn(Device $d) => ["total" => $d->getResource()?->getDiskUsed() + $d->getResource()?->getDiskAvailable(), "current" => $d->getResource()?->getDiskUsed()], key: "disk"),

            new TextColumn("OS", fn(Device $d) => $d->getResource()?->getOsVersionCodenName() ?? "-", key: "os"),
            new TextColumn("Node version", fn(Device $d) => $d->getResource()?->getNodeVersion() ?? "", key: "nodeVersion"),
            new TextColumn("Updates", fn(Device $d) => $d->getUpdates()->count(), key: "updates"),

            new DateColumn("Aktualisiert um", fn(Device $d) => $d->getResource()?->getUpdatedAt(), key: "updatedAt"),
        ];
    }

    public function tableHeader(): string|null
    {
        return $this->label;
    }
}
