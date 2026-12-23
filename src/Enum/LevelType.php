<?php

namespace App\Enum;

use App\Components\Datatable\Filter\HasLabel;

enum LevelType: string implements HasLabel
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

    public function color(): string
    {
        return match ($this) {
            self::Success => ColorType::Green->value,
            self::Warning => ColorType::Yellow->value,
            self::Error => ColorType::Red->value,
        };
    }
}

