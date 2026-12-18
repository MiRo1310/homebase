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
    )
    {
        parent::__construct($label, $align, $key);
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
     * @return array<string, string|bool|int>|null
     */
    public function renderComponentValues(object $row): array|null
    {
        $value = ($this->value)($row);

        $hideOnNull = $this->hideOnZero && $value === 0;
        return [
            "color" => $this->color->value,
            "componentValue" => $this->columnValue . ($this->hideValue || $value instanceof \DateTimeImmutable ? "" : (string)($value ?? "-")),
            "show" => $value !== null && $value !== "" && !$hideOnNull];
    }


}
