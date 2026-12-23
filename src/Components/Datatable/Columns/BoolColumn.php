<?php

namespace App\Components\Datatable\Columns;

use App\Enum\ColumnType;

/**
 * @template T of object
 * @extends Column<T>
 */
class BoolColumn extends Column
{

    /** @param \Closure(T): (bool|null) $value */
    public function __construct(
        string           $label,
        private \Closure $value,
        string           $align = 'left',
        ?string          $key = null,
        bool             $sortable = false,
    )
    {
        parent::__construct($label, $sortable, $align, $key);
    }

    public function renderComponent(): ?ColumnType
    {
        return ColumnType::BoolIcon;
    }

    /** @param T $row
     * @return array<string, bool>     *
     */
    public function render(object $row): array
    {
        return ["value" => ($this->value)($row) ?? false];

    }
}
