<?php

namespace App\EndOfLife\Enum;

enum EndOfLifeVersionType: string
{
    case LATEST = "latest";

    case LTS = "lts";

    case CURRENT = "current";
}
