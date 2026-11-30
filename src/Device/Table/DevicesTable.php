<?php

namespace App\Device\Table;

use App\Components\Datatable\Column;
use App\Components\Datatable\Table;
use App\Components\Datatable\TextColumn;
use App\Entity\Device;

/** @extends Table<Device> */
class DevicesTable extends Table
{

    /**
     * @return Column<Device>[]
     */
    public function columns(): array
    {
        return [
            new TextColumn("Id", fn(Device $d) => $d->getId()),
            new TextColumn("Name", fn(Device $d) => $d->getName()),
            new TextColumn("Host", fn(Device $d) => $d->getHost()),
            new TextColumn("Port", fn(Device $d) => $d->getPort()),
            new TextColumn("Benutzername", fn(Device $d) => $d->getUsername()),
            new TextColumn("Erstellt am", fn(Device $d) => $d->getCreatedAt()),
            new TextColumn("Aktualisiert am", fn(Device $d) => $d->getUpdatedAt()),
        ];
    }

    public function tableHeader(): string|null
    {
        return "Geräteliste";
    }
}
