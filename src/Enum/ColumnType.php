<?php

namespace App\Enum;

enum ColumnType: string
{
    case UsageBar = "UsageBar";
    case Button = "button";
    case IconButton = "/button/icon";
    case DeleteAndModal = "deleteAndModal";
    case BoolIcon = "bool-icon";

    case LevelBadge = "level-badge";
    case Badge = "badge";
    case PreCode = "preCode";
}
