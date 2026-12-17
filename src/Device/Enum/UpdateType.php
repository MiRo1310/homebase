<?php

namespace App\Device\Enum;

enum UpdateType: string
{
    case Security = "security";

    case Regular = "regular";

    case Total = "total";
}
