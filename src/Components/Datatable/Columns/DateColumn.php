<?php

namespace App\Components\Datatable\Columns;

use App\Components\Datatable\Enum\DateType;
use App\Enum\ColumnType;

/**
 * @template T of object
 * @extends Column<T>
 */
class DateColumn extends Column
{

    /** @param \Closure(T): (null|\DateTimeImmutable|\DateTime) $value */
    public function __construct(
        string           $label,
        private \Closure $value,
        private DateType $dateType = DateType::Datetime,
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
        $value = ($this->value)($row);
        if ($value instanceof (\DateTimeInterface::class)) {
            return
                ["value" => $value->format(
                    match ($this->dateType) {
                        DateType::Datetime => "d.m.y H:i:s",
                        DateType::Date => "d.m.y"
                    }
                )];
        }


        return ["value" => (string)$value];
    }
}
