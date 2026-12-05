<?php

namespace App\Components\Datatable;

use App\Enum\ColumnType;

/** @template T of object */
abstract class Column
{
    public function __construct(
        public string $label,
        public string $align = 'left',
    )
    {
    }

    /** @param T $row */
    abstract public function render(object $row): string;

    abstract public function renderComponent(): ?ColumnType;

    /** @param T $row */
    abstract public function renderComponentValues(object $row): array|null;

}
