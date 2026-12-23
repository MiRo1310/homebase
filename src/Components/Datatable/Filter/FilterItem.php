<?php

namespace App\Components\Datatable\Filter;

class FilterItem
{
    public function __construct(public string $value, private readonly ?string $label = null)
    {
    }

    public function getLabel(): string
    {
        return $this->label ?? ucfirst($this->value);
    }


}
