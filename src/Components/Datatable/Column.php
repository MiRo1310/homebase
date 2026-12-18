<?php

namespace App\Components\Datatable;

use App\Enum\ColumnType;

/** @template T of object */
abstract class Column
{
    public function __construct(
        public string  $label,
        public string  $align = 'left',
        public ?string $key = null
    )
    {
    }

    /** @param T $row */
    abstract public function render(object $row): string|bool;

    abstract public function renderComponent(): ?ColumnType;

    /**
     * @param T $row
     * @return array<string, string>|null
     */
    abstract public function renderComponentValues(object $row): array|null;

    public function getTdClasses(): string
    {
        return "";
    }

    public function getThClasses(): string
    {
        return "";
    }
}
