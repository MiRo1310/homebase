<?php

namespace App\EndOfLife\Table;

use App\Components\Datatable\Columns\BoolColumn;
use App\Components\Datatable\Columns\Column;
use App\Components\Datatable\Columns\DateColumn;
use App\Components\Datatable\Columns\TextColumn;
use App\Components\Datatable\Enum\DateType;
use App\Components\Datatable\Table;
use App\Components\Datatable\TableState;
use App\Entity\OsVersionSupport;
use Illuminate\Http\Request;


/** @extends Table<OsVersionSupport> */
class EolTable extends Table
{
    public function __construct(array $rows, TableState $tableState, private readonly string $label, private readonly string $distribution)
    {
        parent::__construct($rows, $tableState);
    }

    /**
     * @return Column<OsVersionSupport>[]
     */
    function columns(): array
    {
        $columns = [
            new TextColumn("Version", fn(OsVersionSupport $o) => $o->getName(), key: "name"),
            new TextColumn("Distribution", fn(OsVersionSupport $o) => $o->getOsId(), key: "osId"),
            new TextColumn("Codename", fn(OsVersionSupport $o) => $o->getCodeName(), key: "codename"),
            new DateColumn("Support bis", fn(OsVersionSupport $o) => $o->getEolFrom(), dateType: DateType::Date, key: "eolFrom"),
            new DateColumn("Veröffentlicht am", fn(OsVersionSupport $o) => $o->getReleaseDate(), dateType: DateType::Date, key: "releaseDate"),
        ];
        if ($this->distribution !== 'debian') {
            $columns[] = new BoolColumn("LTS", fn(OsVersionSupport $o) => $o->isLts(), key: "isLts");
        }

        $columns[] = new DateColumn("Aktualisiert am", fn(OsVersionSupport $o) => $o->getUpdatedAt(), key: "updatedAt");
        $columns[] = new DateColumn("Erstellt am", fn(OsVersionSupport $o) => $o->getCreatedAt(), key: "createdAt");

        return $columns;
    }

    public function tableHeader(): string|null
    {
        return $this->label;
    }
}
