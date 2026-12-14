<?php

namespace App\Device\Enum;

enum UpgradeStatus
{
    case Running;
    case Succeeded;
    case Failed;
    case LogMissing;
}
