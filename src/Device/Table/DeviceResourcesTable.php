<?php

namespace App\Device\Table;

use App\Components\Datatable\Column;
use App\Components\Datatable\NavigationIconColumn;
use App\Components\Datatable\Table;
use App\Components\Datatable\TextColumn;
use App\Components\Datatable\UsageBarColumn;
use App\Entity\Device;

/** @extends Table<Device> */
class DeviceResourcesTable extends Table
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
            new TextColumn("Kerne", fn(Device $d) => $d->getRessource()?->getCores()),
            new UsageBarColumn("Cpu Usage", fn(Device $d) => ["total" => 100, "current" => ($d->getRessource()?->getCpuUsagePercent() ?? 0) * 100]),
            new UsageBarColumn("RAM Usage", fn(Device $d) => ["total" => $d->getRessource()?->getMemTotal(), "current" => $d->getRessource()?->getMemUsed()]),
            new UsageBarColumn("Swap Usage", fn(Device $d) => ["total" => $d->getRessource()?->getSwapTotal(), "current" => $d->getRessource()?->getSwapUsed()]),
            new UsageBarColumn("Disk Usage", fn(Device $d) => ["total" => $d->getRessource()?->getDiskUsed() + $d->getRessource()?->getDiskAvailable(), "current" => $d->getRessource()?->getDiskUsed()]),

            new TextColumn("Updates", fn(Device $d) => $d->getUpdates()->count()),

            new TextColumn("Aktualisiert um", fn(Device $d) => $d->getRessource()?->getUpdatedAt()),
        ];
    }

    public function tableHeader(): string|null
    {
        return "Geräteliste inclusive verfügbaren Updates";
    }
}
