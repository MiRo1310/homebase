<?php

namespace App\Components\Datatable\Types;

class TextObject
{
    public function __construct(public ?string $text, public string $class)
    {
    }
}
