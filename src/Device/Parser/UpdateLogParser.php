<?php

namespace App\Device\Parser;

use App\Device\Enum\UpgradeStatus;

class UpdateLogParser
{
    public function getUpdateLogMessage(string $log): UpgradeStatus
    {
        if (str_contains($log, "No such file or directory")) {
            return UpgradeStatus::LogMissing;
        }
        if (str_starts_with($log, "EXIT=0")) {
            return UpgradeStatus::Succeeded;
        }
        if (str_starts_with($log, "EXIT=")) {
            return UpgradeStatus::Failed;
        }

        return UpgradeStatus::Running;
    }
}
