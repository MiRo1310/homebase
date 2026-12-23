<?php

namespace App\Components\Datatable\Columns;

use App\Components\Datatable\Types\Badge;
use App\Enum\ColumnType;
use App\Enum\LevelType;

/** @template T of object */
abstract class Column
{
    public function __construct(
        public string  $label,
        public bool    $sortable,
        public string  $align = 'left',
        public ?string $key = null,
    )
    {
    }

    /**
     * @param T $row
     * @return array<string, string|bool|\DateTimeInterface|int|float|LevelType|Badge>|null
     */
    abstract public function render(object $row): array|null;

    abstract public function renderComponent(): ?ColumnType;


    public function getTdClasses(): string
    {
        return "";
    }

    public function getThClasses(): string
    {
        return "";
    }
}
