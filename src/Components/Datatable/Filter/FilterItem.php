<?php

namespace App\Components\Datatable\Filter;

use App\Enum\ColorType;

class FilterItem
{
    public function __construct(public string $value, private readonly ColorType $color = ColorType::Neutral, private readonly ?string $label = null)
    {
    }

    public function getLabel(): string
    {
        return $this->label ?? ucfirst($this->value);
    }

    public function getColorType(): ColorType
    {
        return $this->color;
    }
}
