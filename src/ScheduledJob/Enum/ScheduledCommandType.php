<?php

namespace App\ScheduledJob\Enum;

use App\Enum\CommandType;

enum ScheduledCommandType: string
{
    case DeviceSyncUpdate = CommandType::DeviceSyncUpdate->value;
    case DeviceSyncResource = CommandType::DeviceSyncResource->value;
    case DeviceRefreshPackageList = CommandType::DeviceRefreshPackageList->value;
    case RefreshReleases = CommandType::RefreshReleases->value;
    case CheckInstallFinished = CommandType::CheckInstallFinished->value;
    case RemoveExpiredLogs = CommandType::RemoveExpiredLogs->value;
    case EndOfLifeForAllDevices = CommandType::EndOfLifeForAllDevices->value;

    public function getExpression(): string
    {
        return match ($this) {
            self::DeviceSyncUpdate => '0 1 * * *',
            self::DeviceSyncResource => '*/20 * * * *',
            self::DeviceRefreshPackageList => '0 23 * * *',
            self::RefreshReleases => '0 * * * *',
            self::CheckInstallFinished => '*/5 * * * *',
            self::RemoveExpiredLogs => '0 2 * * *',
            self::EndOfLifeForAllDevices => '0 5 * * *',
        };
    }
}

