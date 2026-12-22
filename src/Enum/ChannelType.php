<?php

namespace App\Enum;

enum ChannelType: string
{
    case Device = "device";
    case DevicePackageList = "device-package-list";
    case DeviceResource = "device-resource";
    case DeviceUpdates = "device-updates";
    case DeviceUpgrade = "device-upgrade";
    case DeviceUpdateFinished = "device-update-finished";
    case DeviceResetUpgradeStarted = "device-reset-upgrade-started";

    case TestConnection = "device-test-connection";

    case ApplicationRefresh = "application-refresh";

    case EndOfLifeFetch = "end-of-life-fetch";

    case MailConnect = "mail-connect";

    case Schedule = "schedule";
}
