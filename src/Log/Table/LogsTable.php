<?php

namespace App\Log\Table;

use App\Components\Datatable\Columns\Column;
use App\Components\Datatable\Columns\DateColumn;
use App\Components\Datatable\Columns\LevelColumn;
use App\Components\Datatable\Columns\PreCodeColumn;
use App\Components\Datatable\Columns\TextColumn;
use App\Components\Datatable\Filter\FilterGroup;
use App\Components\Datatable\Table;
use App\Entity\Log;
use App\Enum\ChannelType;
use App\Enum\LevelType;

/** @extends Table<Log> */
class LogsTable extends Table
{
    /**
     * @return Column<Log>[]
     */
    public function columns(): array
    {
        return [
            new LevelColumn("Level", fn(Log $d) => $d->getLevel(), key: "level", sortable: true),
            new TextColumn("Anzahl", fn(Log $d) => $d->getCount(), key: "count", sortable: true),
            new TextColumn("Kanal", fn(Log $d) => $d->getChannel()->value, key: "channel"),
            new TextColumn("Nachricht", fn(Log $d) => $d->getMessage(), key: "message"),
            new PreCodeColumn("Kontext", fn(Log $d) => $d->getContext() === null
                ? ''
                : (string)json_encode($d->getContext(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), key: "context"),
            new TextColumn("Gerät", fn(Log $d) => $d->getDevice()?->getName() ?? "-", key: "device"),
            new DateColumn("Erste mal aufgetreten", fn(Log $d) => $d->getCreatedAt(), key: "createdAt", sortable: true),
            new DateColumn("Letzte mal aufgetreten", fn(Log $d) => $d->getLastSeenAt(), key: "lastSeenAt", sortable: true),
        ];
    }

    /**
     * @return array<FilterGroup>
     */
    public function filterGroups(): array
    {
        return [
            FilterGroup::fromEnum("level", LevelType::class, "Level"),
            FilterGroup::fromEnum("channel", ChannelType::class, "Kanal"),
        ];
    }

    public function tableHeader(): string|null
    {
        return "Logs";
    }
}
