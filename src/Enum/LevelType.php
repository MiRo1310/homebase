<?php

namespace App\Enum;

enum LevelType: string
{
    case Success = "success";

    case Error = "error";

    case Warning = "warning";
}
