# TODO

Stand: 25.11.2026, Branch `feature/add-connection`

## Erledigt

- [x] `app:device:sync-updates [name]` – Update-Infos per SSH (`apt-get -s upgrade`) abrufen
- [x] Fehlerbehandlung pro Gerät: Ein nicht erreichbares Gerät bricht den Lauf nicht ab, Exit-Code 1 bei Fehlern
- [x] Entity `DeviceUpdate` (1:n zu `Device`), bei Erfolg wird die Liste ersetzt, bei Fehler bleibt sie unverändert
- [x] Unit-Tests für `DeviceService` (unbekanntes Gerät, offline, falscher User, gemischt, Erfolg)
- [x] Symfony Scheduler: täglich 23:00 `app:device:sync-updates` (`src/Schedule.php`)
- [x] Doku nach `docs/` aufgeteilt

## Als Nächstes: Systemwerte (RAM, Swap, Festplatte, CPU, Uptime)

Befehle und Ausgaben sind auf dem MySQL-Container (192.168.1.215, LXC 104) geprüft.

**Aufbau (entschieden):**

- Getrennt von den Updates: eigener Command `app:device:sync-resources` und eigener Schedule-Eintrag (z. B.
  `every('15 minutes')`), Updates bleiben bei täglich 23:00
- Jeder Lauf öffnet eine Verbindung pro Gerät. Innerhalb des Ressourcen-Laufs alle Befehle in **einem** `exec()`
- Gemeinsamen Ablauf (Geräte laden → verbinden → abfragen → speichern → Fehler zählen → trennen) nicht kopieren,
  sondern einmal bauen (z. B. zwei Services + gemeinsamer Baustein mit Callable)
- Namen: `fetch…` statt `get…` für Methoden, die per SSH holen (`fetchResourceUsage()`, `fetchUpdates()`); DTO
  `ResourceUsage`; Methode, DTO und Entity einheitlich benennen
- Eigener Parser `ResourceUsageParser` (nicht in den `AptUpgradeParser`): bekommt die ganze Ausgabe, teilt an den
  Trennzeilen, private Methode pro Abschnitt
- Bei kurzem Intervall: SSH-Timeout setzen und/oder Lock, damit sich Läufe nicht überlappen

- [ ] Command `app:device:sync-resources` + Eintrag in `src/Schedule.php`
- [ ] Gemeinsamen Ablauf für beide Syncs herausziehen, `getDeviceUpdates()` → `fetchUpdates()`
- [x] Alle Ressourcen-Befehle in **einem** `exec()` mit Trennzeilen `=====` abfragen (`DeviceService`, Reihenfolge:
  meminfo → df → CPU → uptime)
- [x] `RessourceUsageParser::parseRessourceList()` teilt an den Trennern auf, private Methode pro Abschnitt, gibt
  `Ressource` zurück (kein Array)
- [x] DTOs (`readonly`, Constructor Promotion, verschachtelt) in `src/Device/Dto/`: `Ressource` mit `MemoryUsage`,
  `DiskUsage`, `CpuUsage`, `upTime`
  - Hinweis: Im Plan hieß das DTO `ResourceUsage`, im Code jetzt `Ressource`. Entscheiden, ob umbenannt wird
    (Methode, DTO und Entity einheitlich)
- [x] **Parser `/proc/meminfo`** → `MemoryUsage` mit `getMemUsed()` / `getSwapUsed()`
  - nur `MemTotal`, `MemAvailable`, `SwapTotal`, `SwapFree` verwenden (andere Felder zeigen im LXC teils Host-Werte)
  - RAM belegt = `MemTotal − MemAvailable` (nicht `MemFree`)
  - Swap belegt = `SwapTotal − SwapFree`
  - Stolperfallen: Zeilen ohne `kB` (`HugePages_*`), Klammern im Schlüssel (`Active(anon)`)
- [x] **Parser `df -P -B1 /`** → `DiskUsage`
  - Datenzeile per Position (Zeile nach der Kopfzeile), **nicht** nach `/dev/` oder `Filesystem` suchen (ZFS,
    overlay, NFS bzw. deutsche Locale „Dateisystem“)
  - `Used + Available ≠ 1-blocks` (reservierte Blöcke)
- [x] **Parser CPU über `/sys/fs/cgroup/cpu.stat`** → `CpuUsage` mit `getUsagePercent()`
  - zwei Messungen von `usage_usec` mit `date +%s%N` dazwischen, auf dem Gerät gemessen
  - Auslastung = Δ`usage_usec` / (Δzeit in µs × Kerne)
  - Kerne: `cpu.max` = `max ...` → `nproc`, sonst Kontingent ÷ Periode (`float`, z. B. 1,5)
  - **nicht** `/proc/loadavg` verwenden: zeigt im LXC die Werte des Hosts
- [ ] **Uptime über `/proc/uptime`** (Parsen läuft schon inline in `parseRessourceList`)
  - nur die erste Zahl (Sekunden seit dem Start); die zweite ist die Leerlaufzeit aller Kerne, im LXC wegen lxcfs ≈
    gleich
  - prüfen, ob LXC 104 wirklich die Container-Uptime liefert (mit der Proxmox-Oberfläche vergleichen)
  - entscheiden: Sekunden speichern oder `bootedAt = jetzt − uptime` (bleibt stabil, Neustart erkennbar)
- [ ] `dd($ressource)` in `DeviceService` entfernen
- [ ] Parser-Tests mit den echten Ausgaben als Testdaten (wie `AptUpgradeParserTest`)
  - CPU-Messung LXC 104: Δusage 7199 µs, Δzeit 1002010542 ns, 3 Kerne, `max 100000` → ≈ 0,24 %
    (`assertEqualsWithDelta`)
  - zusätzlich `cpu.max` = `150000 100000` → 1,5 Kerne
  - Randfälle: fehlender Abschnitt (kein Trenner), Feld in meminfo fehlt (`array_find` → `null`)
- [ ] Entity für den aktuellen Stand (z. B. `DeviceResourceUsage`, 1:1 zu `Device`) + Migration
  - Einheit festlegen: kB mit `INT` oder Byte mit `bigint` (Byte passt **nicht** in `INT`: max. ca. 2 GB)
  - **Felder überschreiben statt löschen und neu anlegen**, sonst wachsen die IDs bei jedem Lauf
- [ ] Tests für den Ressourcen-Sync (`exec`-Stub mit `willReturnCallback` je nach Befehl)
- [ ] Entscheiden: Zählt ein Teilfehler (z. B. nur CPU fehlt) als „Gerät fehlgeschlagen“?
- [ ] Doku in `docs/` ergänzen

## Offene Punkte / Aufräumen

- [ ] `SshConnection.php:7` – PHPUnit-Import entfernen, Rückgabetyp nur `SSH2`
- [ ] `DeviceService::getDeviceUpdates()` – `Packages|false` → `?Packages`
- [ ] `Device::setUpdates()` entfernen (Liste nur über `getUpdates()->clear()/add()` ändern)
- [ ] Test: Bei einem fehlgeschlagenen Gerät wird kein `flush()` aufgerufen (`createMock` + `expects($this->never())`)
- [ ] Gerät „Php Backend“ in der Tabelle `device` umbenennen (ist die MySQL-DB)
- [ ] Altlasten aus dem Shop-Projekt: README-Titel, `KONZEPT.md`, `/products` in `docs/setup.md`, Fixture-Hinweis zu
  `Category`
- [ ] Zeitzone für den Scheduler beim Deployment prüfen (Docker meist UTC), ggf. `Europe/Berlin` mitgeben

## Später / im Hinterkopf

- [ ] Worker auf dem Server dauerhaft betreiben (eigener Container mit `restart: unless-stopped`, systemd oder
  Supervisor), siehe `docs/scheduler.md`
- [ ] Verlauf für CPU/RAM → InfluxDB + Grafana statt MySQL
- [ ] Alternative für Container-Werte: Proxmox-API (`/nodes/<node>/lxc/<id>/status/current`)
- [ ] ID-Wachstum in `device_update` beobachten. Falls nötig: `bigint`, Abgleich statt delete+insert oder
  zusammengesetzter Schlüssel (`device_id`, `name`). **Kein** `TRUNCATE` (Daten nicht erreichbarer Geräte gingen
  verloren)
