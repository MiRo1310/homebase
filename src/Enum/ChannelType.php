<?php

namespace App\Enum;

use App\Components\Datatable\Filter\HasColor;
use App\Components\Datatable\Filter\HasLabel;

enum ChannelType: string implements HasLabel, HasColor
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
    case ApplicationUpdate = "application-update";

    case EndOfLifeFetch = "end-of-life-fetch";

    case MailConnect = "mail-connect";

    case Schedule = "schedule";

    case TableCookieStore = "table-cookie-store";


    public function label(): string
    {
        $label = match ($this) {
            self::Device => "Gerät",
            self::DevicePackageList => "Gerät: Paketlisten",
            self::DeviceResource => "Gerät: Ressourcen",
            self::DeviceUpdates => "Gerät: Updates",
            self::DeviceUpgrade => "Gerät: Upgrade",
            self::DeviceUpdateFinished => "Gerät: Upgrade beendet",
            self::DeviceResetUpgradeStarted => "Gerät: Upgrade zurückgesetzt",
            self::TestConnection => "Verbindungstest",
            self::ApplicationRefresh => "Anwendung aktualisieren",
            self::EndOfLifeFetch => "End-of-Life abrufen",
            self::MailConnect => "Mail-Verbindung",
            self::Schedule => "Zeitplan",
            self::ApplicationUpdate => "Anwendungsupdate",
            self::TableCookieStore => "Tabellen Cookie"
        };

        return "{$label} ({$this->value})";
    }

    public function color(): ColorType
    {
        return match ($this) {
            self::Device,
            self::DevicePackageList,
            self::DeviceResource,
            self::DeviceUpdates,
            self::DeviceUpgrade,
            self::DeviceUpdateFinished,
            self::DeviceResetUpgradeStarted,
            self::TestConnection,
            self::ApplicationRefresh,
            self::ApplicationUpdate,
            self::EndOfLifeFetch,
            self::MailConnect,
            self::TableCookieStore,
            self::Schedule => ColorType::Neutral,
        };
    }
}
