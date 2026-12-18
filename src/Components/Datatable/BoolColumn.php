<?php

namespace App\Components\Datatable;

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
    )
    {
        parent::__construct($label, $align, $key);
    }

    public function renderComponent(): ?ColumnType
    {
        return ColumnType::BoolIcon;
    }

    /** @param T $row */
    public function render(object $row): bool
    {
        return ($this->value)($row) ?? false;

    }

    /**
     * @param T $row
     * @return array<string, bool>|null
     */
    public function renderComponentValues(object $row): array|null
    {
        return ["value" => $this->render($row)];
    }
}
