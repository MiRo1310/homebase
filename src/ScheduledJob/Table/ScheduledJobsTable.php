<?php

namespace App\ScheduledJob\Table;

use App\Components\Datatable\BoolColumn;
use App\Components\Datatable\Column;
use App\Components\Datatable\DateColumn;
use App\Components\Datatable\Table;
use App\Components\Datatable\TextColumn;
use App\Entity\ScheduledJob;

/** @extends Table<ScheduledJob> */
class ScheduledJobsTable extends Table
{
    /**
     * @return Column<ScheduledJob>[]
     */
    public function columns(): array
    {
        return [
            new TextColumn("Name", fn(ScheduledJob $d) => $d->getName(), key: "name"),
            new BoolColumn("Success", fn(ScheduledJob $d) => $d->isSuccess(), key: "success"),
            new TextColumn("Message", fn(ScheduledJob $d) => $d->getMessage(), key: "message"),
            new DateColumn("Letztes mal gelaufen am", fn(ScheduledJob $d) => $d->getLastRunAt(), key: "lastRunAt"),
        ];
    }

    public function tableHeader(): string|null
    {
        return "Geräteliste";
    }
}
