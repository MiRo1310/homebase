<?php

namespace App\Components\Datatable\Columns;

use App\Components\Datatable\Types\Badge;
use App\Enum\ColumnType;

/**
 * @template T of object
 * @extends Column<T>
 */
class DynamicBadgeColumn extends Column
{

    /** @param \Closure(T): (Badge) $value */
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
        return ColumnType::Badge;
    }

    /** @param T $row
     * @return array<string, string|bool|int>
     * */
    public function render(object $row): array
    {
        $badge = ($this->value)($row);

        return [
            "color" => $badge->color->value,
            "componentValue" => $badge->label,
            "show" => $badge->show];
    }
}
