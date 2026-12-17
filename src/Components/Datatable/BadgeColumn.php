<?php

namespace App\Components\Datatable;

use App\Enum\ColorType;
use App\Enum\ColumnType;

/**
 * @template T of object
 * @extends Column<T>
 */
class BadgeColumn extends Column
{

    /** @param \Closure(T): (string|\DateTimeImmutable|bool|null) $value */
    public function __construct(
        string            $label,
        private \Closure  $value,
        private ColorType $color,
        private string    $columnValue,
        string            $align = 'left',
    )
    {
        parent::__construct($label, $align);
    }

    public function renderComponent(): ?ColumnType
    {
        return ColumnType::Badge;
    }

    /** @param T $row */
    public function render(object $row): string
    {
        return "";
    }


    /**
     * @param T $row
     * @return array<string, string|bool>|null
     */
    public function renderComponentValues(object $row): array|null
    {
        $value = ($this->value)($row);
        return ["color" => $this->color->value, "componentValue" => $this->columnValue, "show" => $value !== null && $value !== ""];
    }


}
