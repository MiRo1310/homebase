<?php

namespace App\Components\Datatable;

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
        ?string          $key = null
    )
    {
        parent::__construct($label, $align, $key);
    }

    public function renderComponent(): ?ColumnType
    {
        return ColumnType::LevelBadge;
    }

    /** @param T $row */
    public function render(object $row): string
    {
        $level = ($this->value)($row);
        return $level->value;
    }


    /**
     * @param T $row
     * @return array<string, string|LevelType>|null
     */
    public function renderComponentValues(object $row): array|null
    {
        return ["level" => ($this->value)($row)];
    }
}
