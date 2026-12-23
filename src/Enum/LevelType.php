<?php

namespace App\Enum;

use App\Components\Datatable\Filter\HasColor;
use App\Components\Datatable\Filter\HasLabel;

enum LevelType: string implements HasLabel, HasColor
{
    case Success = "success";

    case Error = "error";

    case Warning = "warning";

    public function label(): string
    {
        return match ($this) {
            self::Success => "Erfolgreich",
            self::Warning => "Warnung",
            self::Error => "Fehler",
        };
    }

    public function color(): ColorType
    {
        return match ($this) {
            self::Success => ColorType::Green,
            self::Warning => ColorType::Yellow,
            self::Error => ColorType::Red,
        };
    }
}

