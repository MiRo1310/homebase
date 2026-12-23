<?php

namespace App\ScheduledJob\Table;

use App\Components\Datatable\Columns\BoolColumn;
use App\Components\Datatable\Columns\Column;
use App\Components\Datatable\Columns\DateColumn;
use App\Components\Datatable\Columns\TextColumn;
use App\Components\Datatable\Table;
use App\Entity\ScheduledJob;
use App\ScheduledJob\Enum\ScheduledCommandType;
use Cron\CronExpression;
use DateTime;

/** @extends Table<ScheduledJob> */
class ScheduledJobsTable extends Table
{
    /**
     * @return Column<ScheduledJob>[]
     */
    public function columns(): array
    {
        return [
            new TextColumn("Name", fn(ScheduledJob $s) => $s->getName(), key: "name"),
            new BoolColumn("Success", fn(ScheduledJob $s) => $s->isSuccess(), key: "success"),
            new TextColumn("Message", fn(ScheduledJob $s) => $s->getMessage(), key: "message"),
            new TextColumn("Schedule", fn(ScheduledJob $s) => ScheduledCommandType::tryFrom($s->getName())?->getExpression(), key: "schedule"),
            new TextColumn("Nächste Ausführung in", fn(ScheduledJob $s) => $this->formatIn($this->getNextRun(ScheduledCommandType::tryFrom($s->getName())?->getExpression())), key: "nextRunAt"),
            new DateColumn("Nächste Ausführung", fn(ScheduledJob $s) => $this->getNextRun(ScheduledCommandType::tryFrom($s->getName())?->getExpression()), key: "nextRunAt"),
            new DateColumn("Letzte gelaufene Ausführung", fn(ScheduledJob $s) => $s->getLastRunAt(), key: "lastRunAt"),
        ];
    }

    public function tableHeader(): string|null
    {
        return "Geräteliste";
    }

    private function getNextRun(?string $cron): DateTime|null
    {
        if (!$cron) {
            return null;
        }
        return (new CronExpression($cron))->getNextRunDate(new \DateTimeImmutable(), 0, true);
    }

    private function formatIn(?DateTime $next): string
    {
        if (!$next) {
            return "-";
        }

        $i = (new \DateTimeImmutable())->diff($next);

        return match (true) {
            $i->days > 0 => $i->format('in %a T %h Std'),
            $i->h > 0 => $i->format('in %h Std %i Min'),
            default => $i->format('in %i Min'),
        };
    }

}
