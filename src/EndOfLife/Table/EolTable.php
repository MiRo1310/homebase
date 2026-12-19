<?php

namespace App\EndOfLife\Table;

use App\Components\Datatable\BoolColumn;
use App\Components\Datatable\Column;
use App\Components\Datatable\DateColumn;
use App\Components\Datatable\Enum\DateType;
use App\Components\Datatable\Table;
use App\Components\Datatable\TextColumn;
use App\Entity\OsVersionSupport;


/** @extends Table<OsVersionSupport> */
class EolTable extends Table
{

    /**
     * @return Column<OsVersionSupport>[]
     */
    function columns(): array
    {
        return [
            new TextColumn("Version", fn(OsVersionSupport $o) => $o->getName(), key: "name"),
            new TextColumn("Distribution", fn(OsVersionSupport $o) => $o->getOsId(), key: "osId"),
            new TextColumn("Codename", fn(OsVersionSupport $o) => $o->getCodeName(), key: "codename"),
            new DateColumn("Support bis", fn(OsVersionSupport $o) => $o->getEolFrom(), dateType: DateType::Date, key: "eolFrom"),
            new DateColumn("Veröffentlicht am", fn(OsVersionSupport $o) => $o->getReleaseDate(), dateType: DateType::Date, key: "releaseDate"),
            new BoolColumn("LTS", fn(OsVersionSupport $o) => $o->isLts(), key: "isLts"),
            new DateColumn("Aktualisiert am", fn(OsVersionSupport $o) => $o->getUpdatedAt(), key: "updatedAt"),
            new DateColumn("Erstellt am", fn(OsVersionSupport $o) => $o->getCreatedAt(), key: "createdAt"),
        ];
    }

    public function tableHeader(): string|null
    {
        return "Verfügbare Releases";
    }
}
