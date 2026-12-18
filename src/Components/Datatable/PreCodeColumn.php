<?php

namespace App\Components\Datatable;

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
        ?string          $key = null
    )
    {
        parent::__construct($label, $align, $key);
    }

    public function renderComponent(): ?ColumnType
    {
        return ColumnType::PreCode;
    }

    /** @param T $row */
    public function render(object $row): string
    {
        $value = ($this->value)($row);

        return (string)$value;
    }


    /**
     * @param T $row
     * @return array<string, string>|null
     */
    public function renderComponentValues(object $row): array|null
    {
        $value = ($this->value)($row);

        return ['value' => (string)$value];
    }
}
