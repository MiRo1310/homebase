<?php

namespace App\Components\Datatable\Filter;

use App\Enum\ColorType;

interface HasColor
{
    public function color(): ColorType;
}
