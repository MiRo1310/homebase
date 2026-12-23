<?php

namespace App\Components\Datatable\Columns;

use App\Enum\ColumnType;

/**
 * @template T of object
 * @extends Column<T>
 */
class IconButtonColumn extends Column
{

    /** @param \Closure(T): (string|int|float|null) $value */
    public function __construct(
        string                    $label,
        private readonly \Closure $value,
        private readonly string   $icon,
        private readonly string   $route,
        private readonly \Closure $params,
        private readonly ?string  $color = "",
        string                    $align = 'left',


    )
    {
        parent::__construct($label, false, $align);
    }

    public function renderComponent(): ?ColumnType
    {
        return ColumnType::IconButton;
    }

    /**
     * @param T $row
     * @return array<string, string|int|null>
     */
    public function render(object $row): array
    {
        $value = ($this->value)($row);

        return ["route" => $this->route, 'icon' => $this->icon, "params" => ($this->params)($row), "variant" => "ghost", "iconSize" => 16, "color" => $this->color, "class" => "h-4", "value" => (string)$value];
    }

    public function getTdClasses(): string
    {
        return "";
    }

    public function getThClasses(): string
    {
        return "w-4";
    }


}
