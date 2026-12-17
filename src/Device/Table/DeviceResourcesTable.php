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
            new TextColumn("Kerne", fn(Device $d) => $d->getResource()?->getCores()),
            new UsageBarColumn("Cpu Usage", fn(Device $d) => ["total" => 100, "current" => ($d->getResource()?->getCpuUsagePercent() ?? 0)]),
            new UsageBarColumn("RAM Usage", fn(Device $d) => ["total" => $d->getResource()?->getMemTotal(), "current" => $d->getResource()?->getMemUsed()]),
            new UsageBarColumn("Swap Usage", fn(Device $d) => ["total" => $d->getResource()?->getSwapTotal(), "current" => $d->getResource()?->getSwapUsed()]),
            new UsageBarColumn("Disk Usage", fn(Device $d) => ["total" => $d->getResource()?->getDiskUsed() + $d->getResource()?->getDiskAvailable(), "current" => $d->getResource()?->getDiskUsed()]),

            new TextColumn("OS", fn(Device $d) => $d->getResource()?->getOsVersionCodenName() ?? "-"),
            new TextColumn("Updates", fn(Device $d) => $d->getUpdates()->count()),

            new TextColumn("Aktualisiert um", fn(Device $d) => $d->getResource()?->getUpdatedAt()),
        ];
    }

    public function tableHeader(): string|null
    {
        return "Geräteliste inclusive verfügbaren Updates";
    }
}
