<?php

namespace App\Release\Enum;

enum Application: string
{
    case HOMEBASE = "https://api.github.com/repos/MiRo1310/homebase/releases/latest";
    case CSHARP = "https://api.github.com/repos/MiRo1310/BackendServer/releases/latest";

    public function containerName(): string
    {
        return match ($this) {
            self::HOMEBASE => 'Homebase',
            self::CSHARP => 'C#-Backend',
        };
    }

    public function dockerName(): string
    {
        return match ($this) {
            self::HOMEBASE => 'phpbackend-app-1',
            self::CSHARP => 'BackendServer',
        };
    }
}
