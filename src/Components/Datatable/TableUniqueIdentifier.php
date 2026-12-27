<?php

namespace App\Components\Datatable;

use App\Components\Datatable\Enum\TableIdEnum;

class TableUniqueIdentifier
{
    public function __construct(
        private readonly TableIdEnum $tableIdEnum,
        private readonly ?string     $id = null
    )
    {
    }

    public function getIdentifier(): string
    {
        return $this->id === null ? $this->tableIdEnum->value : $this->tableIdEnum->value . "_" . $this->id;
    }
}
