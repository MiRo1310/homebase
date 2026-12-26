<?php

namespace App\Enum;

enum CommandType: string
{
    case DeviceSyncUpdate = "app:device:sync-updates";
    case DeviceSyncResource = 'app:device:sync-resource';
    case DeviceRefreshPackageList = 'app:device:refresh-package-lists';

    case RefreshApplicationReleases = 'app:refresh:releases';
    case RefreshUpdateStartedApplicationReleases = 'app:refresh:update-started:releases';

    case ApplicationUpdate = "app:application:update";

    case InstallDevicePackages = "app:device:install:packages";

    case CheckInstallFinished = "app:device:install:finished";
    case RemoveExpiredLogs = "app:logs:expired-remove";

    case EndOfLife = "app:end-of-life";
    case EndOfLifeForAllDevices = "app:end-of-life:all-devices";
}
