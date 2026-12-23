<?php

namespace App\Components\Datatable\Columns;

use App\Enum\ColumnType;
use App\Enum\LevelType;

/**
 * @template T of object
 * @extends Column<T>
 */
class LevelColumn extends Column
{

    /** @param \Closure(T): (LevelType) $value */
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
        return ColumnType::LevelBadge;
    }

    /** @param T $row
     * @return array<string,LevelType>
     * */
    public function render(object $row): array
    {
        return ["level" => ($this->value)($row)];
    }
}
