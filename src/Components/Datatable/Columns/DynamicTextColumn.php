<?php

namespace App\Components\Datatable\Columns;

use App\Components\Datatable\Types\TextObject;
use App\Enum\ColumnType;

/**
 * @template T of object
 * @extends Column<T>
 */
class DynamicTextColumn extends Column
{

    /** @param \Closure(T): (TextObject) $value */
    public function __construct(
        string                    $label,
        private readonly \Closure $value,
        string                    $align = 'left',
        ?string                   $key = null,
        bool                      $sortable = false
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
        $data = ($this->value)($row);
        return ["value" => $data->text ?? "", "class" => $data->class];
    }
}
