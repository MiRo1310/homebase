<?php

declare(strict_types=1);

namespace App\Device\Apt;

/**
 * Alle APT-Befehle, die per SSH an die Geräte geschickt werden, an einer Stelle.
 *
 * Die Befehle mit `sudo` müssen Zeichen für Zeichen zu den Regeln in /etc/sudoers.d/phpbackend auf den Geräten passen
 * (siehe docs/geraet-anbinden.md). Wer hier etwas ändert, muss die sudoers-Regel auf allen Geräten mit anpassen,
 * sonst bricht `sudo -n` ohne Passwort ab.
 */
final class AptCommand
{
    /** Laufzeitgrenze auf dem Gerät (`timeout`). Das SSH-Timeout in PHP muss etwas länger sein. */
    public const int REFRESH_PACKAGE_LISTS_TIMEOUT_SECONDS = 120;

    /** Großzügig gewählt: Ein Abbruch mitten in dpkg hinterlässt ein halb installiertes System. */
    public const int UPGRADE_TIMEOUT_SECONDS = 3600;

    /** Paketlisten aktualisieren (root über sudoers-Regel). */
    public const string REFRESH_PACKAGE_LISTS = 'timeout ' . self::REFRESH_PACKAGE_LISTS_TIMEOUT_SECONDS
    . ' sudo -n apt-get -o DPkg::Lock::Timeout=60 update -qq';

    /** Updates installieren, ohne Rückfrage, eigene Konfigurationsdateien bleiben erhalten (root über sudoers-Regel). */
    public const string UPGRADE = 'DEBIAN_FRONTEND=noninteractive timeout ' . self::UPGRADE_TIMEOUT_SECONDS
    . ' sudo -n apt-get -o DPkg::Lock::Timeout=60 -y -o Dpkg::Options::=--force-confdef'
    . ' -o Dpkg::Options::=--force-confold upgrade';

    /** Verfügbare Updates auslesen, nur Simulation (kein root nötig). */
    public const string SIMULATE_UPGRADE = 'apt-get -s upgrade';

    private function __construct()
    {
    }
}
