<?php

namespace App\Components\Datatable\Columns;

use App\Enum\ColorType;
use App\Enum\ColumnType;

/**
 * @template T of object
 * @extends Column<T>
 */
class BadgeColumn extends Column
{

    /** @param \Closure(T): (string|bool|null|int|\DateTimeImmutable) $value */
    public function __construct(
        string            $label,
        private \Closure  $value,
        private ColorType $color,
        private string    $columnValue,
        private bool      $hideValue = false,
        private bool      $hideOnZero = true,
        string            $align = 'left',
        ?string           $key = null,
        bool              $sortable = false,
    )
    {
        parent::__construct($label, $sortable, $align, $key);
    }

    public function renderComponent(): ?ColumnType
    {
        return ColumnType::Badge;
    }

    /** @param T $row
     * @return array{color:ColorType, componentValue: string, show:bool}
     *
     */
    public function render(object $row): array
    {
        $value = ($this->value)($row);

        $hideOnNull = $this->hideOnZero && $value === 0;
        return [
            "color" => $this->color,
            "componentValue" => $this->columnValue . ($this->hideValue || $value instanceof \DateTimeImmutable ? "" : (string)($value ?? "-")),
            "show" => $value !== null && $value !== "" && !$hideOnNull];
    }
}

