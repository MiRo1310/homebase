<?php

namespace App\Log\Table;

use App\Components\Datatable\Column;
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
            new TextColumn("Level", fn(Log $d) => $d->getLevel()->value),
            new TextColumn("Channel", fn(Log $d) => $d->getChannel()->value),
            new TextColumn("Message", fn(Log $d) => $d->getMessage()),
            new TextColumn("Context", fn(Log $d) => $d->getContext() === null
                ? ''
                : (string)json_encode($d->getContext(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
            new TextColumn("Erstellt am", fn(Log $d) => $d->getCreatedAt()),

        ];
    }

    public function tableHeader(): string|null
    {
        return "Logs";
    }
}
