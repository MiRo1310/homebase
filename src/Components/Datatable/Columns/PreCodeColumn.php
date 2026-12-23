<?php

namespace App\Components\Datatable\Columns;

use App\Enum\ColumnType;

/**
 * @template T of object
 * @extends Column<T>
 */
class PreCodeColumn extends Column
{

    /** @param \Closure(T): (string|int|float|null|bool) $value */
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
        return ColumnType::PreCode;
    }

    /** @param T $row
     * @return array<string, string>
     */
    public function render(object $row): array
    {
        $value = ($this->value)($row);

        return ['value' => (string)$value];
    }
}
