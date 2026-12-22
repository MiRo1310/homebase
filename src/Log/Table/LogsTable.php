<?php

namespace App\Log\Table;

use App\Components\Datatable\Column;
use App\Components\Datatable\DateColumn;
use App\Components\Datatable\LevelColumn;
use App\Components\Datatable\PreCodeColumn;
use App\Components\Datatable\Table;
use App\Components\Datatable\TextColumn;
use App\Entity\Log;

/** @extends Table<Log> */
class LogsTable extends Table
{
    /**
     * @return Column<Log>[]
     */
    public function columns(): array
    {
        return [
            new LevelColumn("Level", fn(Log $d) => $d->getLevel(), key: "level"),
            new TextColumn("Anzahl", fn(Log $d) => $d->getCount(), key: "count"),
            new TextColumn("Kanal", fn(Log $d) => $d->getChannel()->value, key: "channel"),
            new TextColumn("Nachricht", fn(Log $d) => $d->getMessage(), key: "message"),
            new PreCodeColumn("Kontext", fn(Log $d) => $d->getContext() === null
                ? ''
                : (string)json_encode($d->getContext(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), key: "context"),
            new TextColumn("Gerät", fn(Log $d) => $d->getDevice()?->getName() ?? "-", key: "device"),
            new DateColumn("Erste mal aufgetreten", fn(Log $d) => $d->getCreatedAt(), key: "createdAt"),
            new DateColumn("Letzte mal aufgetreten", fn(Log $d) => $d->getLastSeenAt(), key: "lastSeenAt"),

        ];
    }

    public function tableHeader(): string|null
    {
        return "Logs";
    }
}
