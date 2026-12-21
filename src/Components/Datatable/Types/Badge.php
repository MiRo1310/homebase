<?php

namespace App\Components\Datatable\Types;

use App\Enum\ColorType;

final readonly class Badge
{
    public function __construct(
        public string    $label,
        public ColorType $color,
        public bool      $show,
    )
    {
    }
}
