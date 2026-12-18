<?php

namespace App\Components\Datatable;

use App\Enum\ColumnType;

/**
 * @template T of object
 * @extends Column<T>
 */
class TextColumn extends Column
{

    /** @param \Closure(T): (string|int|float|null|\DateTimeImmutable) $value */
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
        return null;
    }


    /** @param T $row
     * @return array<string, string>
     * */
    public function render(object $row): array
    {
        $value = ($this->value)($row);

        if ($value instanceof (\DateTimeImmutable::class)) {
            return ["value" => $value->format("d.m.y H:i:s")];
        }

        return ["value" => (string)$value];
    }
}
