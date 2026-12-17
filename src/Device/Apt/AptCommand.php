<?php

declare(strict_types=1);

namespace App\Device\Apt;

/**
 * Alle APT-Befehle, die per SSH an die Geräte geschickt werden, an einer Stelle.
 *
 * Die Befehle mit `sudo` müssen Zeichen für Zeichen zu den Regeln in /etc/sudoers.d/phpbackend auf den Geräten passen
 * (siehe docs/geraet-vorbereiten.md). Wer hier etwas ändert, muss die sudoers-Regel auf allen Geräten mit anpassen,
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

    /** Log des abgekoppelten Upgrades im Home des SSH-Users. Letzte Zeile "EXIT=<code>" = Upgrade fertig. */
    public const string UPGRADE_LOG = '~/apt-upgrade.log';
    public const string GET_UPGRADE_LOG = 'tail -n 1 ' . self::UPGRADE_LOG;

    /**
     * Erst Paketlisten aktualisieren, dann UPGRADE, abgekoppelt von der SSH-Sitzung (läuft weiter, wenn SSH/Worker
     * abbricht), und sofort zurückkehren. Ohne frisches `update` scheitert das Upgrade mit 404, sobald Ubuntu/Debian
     * eine Paketversion ersetzt hat. `&&`: Upgrade nur, wenn `update` geklappt hat.
     * Nach dem Ende schreibt `echo` den Exit-Code (von update bzw. upgrade) als letzte Zeile ins Log.
     * Die sudoers-Regeln bleiben dieselben wie bei REFRESH_PACKAGE_LISTS und UPGRADE, da nur apt-get per sudo läuft.
     *
     * `setsid -f` statt `setsid … &`: Mit `&` meldet die Shell sofort "fertig", phpseclib schließt die Verbindung, und
     * der Hintergrundprozess konnte abgeräumt werden, bevor er sich gelöst und das Log angelegt hatte (per ssh von
     * Hand ging es, aus der App nicht). Ohne `&` legt die Shell das Log noch vor der Rückkehr an, und `setsid -f`
     * forkt selbst in eine neue Sitzung, bevor es zurückkehrt. `setsid -f` gibt es ab util-linux 2.31
     * (Debian 10 / Ubuntu 18.04).
     */
    public const string UPGRADE_DETACHED = 'setsid -f nohup sh -c \'' . self::REFRESH_PACKAGE_LISTS . ' && ' . self::UPGRADE
    . '; echo "EXIT=$?"\''
    . ' > ' . self::UPGRADE_LOG . ' 2>&1 < /dev/null';

    /** Verfügbare Updates auslesen, nur Simulation (kein root nötig). */
    public const string SIMULATE_UPGRADE = 'apt-get -s upgrade';

    private function __construct()
    {
    }
}
