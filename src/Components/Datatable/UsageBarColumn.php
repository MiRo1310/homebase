<?php

namespace App\Components\Datatable;

use App\Enum\ColumnType;

/**
 * @template T of object
 * @extends Column<T>
 */
class UsageBarColumn extends Column
{
    /** @param \Closure(T): (array{total: ?(int|float), current: ?(int|float)}|null) $value */
    public function __construct(
        string                    $label,
        private readonly \Closure $value,
        string                    $align = 'left',
        ?string                   $key = null,
    )
    {
        parent::__construct($label, $align, $key);
    }

    /** @param T $row */
    public function render(object $row): string
    {
        $usage = ($this->value)($row);

        $max = $usage["total"] ?? 0;
        $current = $usage["current"] ?? 0;

        $percent = $max > 0 ? $current / $max : 0;

        return number_format($percent * 100, 2, '.', '');
    }

    /** @param T $row
     * @return array<string, string>
     * */
    public function renderComponentValues(object $row): array
    {
        return ["value" => $this->render($row)];
    }

    public function renderComponent(): ?ColumnType
    {
        return ColumnType::UsageBar;
    }
}
