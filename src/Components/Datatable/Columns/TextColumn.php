<?php

namespace App\Components\Datatable\Columns;

use App\Enum\ColumnType;

/**
 * @template T of object
 * @extends Column<T>
 */
class TextColumn extends Column
{

    /** @param \Closure(T): (string|int|float|null) $value */
    public function __construct(
        string           $label,
        private \Closure $value,
        string           $align = 'left',
        ?string          $key = null,
        bool             $sortable = false
    )
    {
        parent::__construct($label, $sortable, $align, $key);
    }

    public function renderComponent(): ?ColumnType
    {
        return null;
    }


    /** @param T $row
     * @return array<string, string>
     * */
    public function render(object $row): array
    {
        return ["value" => (string)($this->value)($row)];
    }
}
