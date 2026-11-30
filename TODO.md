# TODO

Stand: 28.11.2026, Branch `feature/add-connection`

Reihenfolge: erst Phase 1 (Paketlisten aus dem Code), dann Phase 2 (Server), danach Phase 3 (Funktionen).
Jeder Schritt endet mit einem Test, an dem man sieht, dass er fertig ist.

**Grundsatz:** Alles zuerst nur für **ein** Gerät (LXC 104) fertig machen. Die Einrichtung auf dem Gerät wird dabei
gleich **vollständig** gemacht (auch die Regel für das spätere Upgrade), damit jedes Gerät nur **einmal** angefasst
werden muss. Weitere Geräte werden später nur noch nach der Checkliste in `docs/` eingerichtet.

## Phase 1: Paketlisten aus dem Code aktualisieren (`apt-get update`)

Hintergrund: `apt-get -s upgrade` vergleicht nur mit den lokalen Paketlisten. Sind die alt, zeigt das Dashboard alte
Updates. Bekanntes Problem: ein hängendes `apt-get update` hält den APT-Lock, der nächste Lauf scheitert („Could not get
lock …“).

### 1.1 LXC 104 einmalig vollständig einrichten

Alles auf dem **Gerät** als root (`pct enter 104` auf dem Proxmox-Host). Eine root-Sitzung offen lassen, solange an
sudoers gearbeitet wird.

- [x] APT-Version prüfen (`apt-get --version`), `DPkg::Lock::Timeout` gibt es ab 1.9.11
    - aktuelles Gerät hat 2.7.14 (amd64)
- [x] Prüfen, mit welchem Benutzer PHP sich verbindet (Spalte `username` in `device`), ggf. eigenen Benutzer anlegen
  statt `root`
- [x] `sudo` installiert? (`command -v sudo`, sonst `apt install sudo`), Pfad von `apt-get` prüfen
  (`command -v apt-get`, meist `/usr/bin/apt-get`)
- [x] sudoers-Datei **mit beiden Regeln** anlegen: `visudo -f /etc/sudoers.d/phpbackend`

 ```
  Defaults:deviceuser env_keep += "DEBIAN_FRONTEND"
  deviceuser ALL=(root) NOPASSWD: /usr/bin/apt-get -o DPkg\:\:Lock\:\:Timeout\=60 update -qq
  deviceuser ALL=(root) NOPASSWD: /usr/bin/apt-get -o DPkg\:\:Lock\:\:Timeout\=60 -y -o Dpkg\:\:Options\:\:\=--force-confdef -o Dpkg\:\:Options\:\:\=--force-confold upgrade
  ```

    - `deviceuser` durch den echten Benutzer ersetzen
    - `:` und `=` in den Argumenten mit `\` maskieren (nur in der sudoers-Datei, nicht im echten Befehl)
    - **kein Punkt im Dateinamen**, sonst wird die Datei stillschweigend ignoriert
    - **keine Platzhalter** wie `apt-get *` (sonst wäre auch `apt-get install` erlaubt → root)
    - `env_keep` lässt `DEBIAN_FRONTEND` durch, das `sudo` sonst entfernt (nötig, damit das Upgrade nie nachfragt)
    - Entscheidung `upgrade` statt `full-upgrade`: installiert keine neuen Abhängigkeiten und entfernt nichts

- [x] Prüfen: `visudo -cf /etc/sudoers.d/phpbackend` → „parsed OK“, Rechte `0440 root root`
- [x] Die beiden Befehle festlegen, die PHP später **genau so** schickt:
    - Paketlisten: `timeout 120 sudo -n apt-get -o DPkg::Lock::Timeout=60 update -qq`
    - Upgrade: `DEBIAN_FRONTEND=noninteractive timeout 3600 sudo -n apt-get -o DPkg::Lock::Timeout=60 -y -o
      Dpkg::Options::=--force-confdef -o Dpkg::Options::=--force-confold upgrade`
    - `timeout` beendet den Prozess auf dem Gerät (Lock wird frei), auch wenn PHP schon aufgegeben hat. Beim Upgrade
      großzügig wählen: Ein Abbruch mitten in `dpkg` hinterlässt ein halb installiertes System (`dpkg --configure -a`
      nötig)
    - `-n`: ohne Berechtigung sofort abbrechen statt auf ein Passwort zu warten
- Test: als SSH-Benutzer zeigt `sudo -n -l` genau die beiden Regeln
- Test: `ssh <user>@<host> "timeout 120 sudo -n apt-get -o DPkg::Lock::Timeout=60 update -qq; echo EXIT=\$?"` gibt
  `EXIT=0` ohne Passwortabfrage
- Test (Gegenprobe): `sudo -n apt-get install htop` wird abgelehnt
- Optional: das Upgrade einmal von Hand mit dem genauen Befehl auslösen, `echo $?` gibt 0

### 1.2 Checkliste „Neues Gerät anbinden“ in `docs/`

Damit weitere Geräte später ohne Nachdenken eingerichtet werden können.

- [x] Alle Schritte aus 1.1 als Checkliste (`docs/geraet-anbinden.md`): Benutzer, öffentlicher SSH-Schlüssel in
  `authorized_keys`, `sudo`,
  sudoers-Datei (vollständiger Inhalt zum Kopieren), Prüfung mit `visudo -cf`, Tests per `ssh … "…; echo EXIT=\$?"`
- [x] Die beiden Befehle aus PHP im Code an **einer** Stelle halten (`src/Device/Apt/AptCommand.php`) (z. B.
  Klassenkonstanten) und in der Doku darauf
  verweisen, damit sudoers-Regel und PHP-Befehl nicht auseinanderlaufen
- Test: Die Checkliste noch einmal Schritt für Schritt gegen LXC 104 durchgehen, alles stimmt

### 1.3 Eigener Baustein: Paketlisten aktualisieren

Getrennt vom Auslesen der Updates (eigene Methode, eigener Command, eigener Schedule-Eintrag). Kombiniert wird erst
eine Ebene höher, z. B. später im Handler für den Button „Jetzt prüfen“ (erst aktualisieren, dann auslesen).

- [x] Eigene Methode im Service, z. B. `refreshPackageLists()` (getrennt vom Auslesen per `apt-get -s upgrade`)
- [x] Exit-Code prüfen (`$ssh->getExitStatus()`), Fehler (Lock, kein Netz) pro Gerät zählen wie beim Sync
- [x] SSH-Timeout in PHP etwas länger als das `timeout` auf dem Gerät (z. B. 150 s zu 120 s)
- [x] Eigener Command, z. B. `app:device:refresh-package-lists [name]`
- [x] Eigener Eintrag in `src/Schedule.php`, mit Abstand **vor** `app:device:sync-updates` (z. B. 22:30 und 23:00),
  der Abstand muss größer sein als das `timeout`
    - Solange nur LXC 104 eingerichtet ist, schlägt der Job für alle anderen Geräte fehl (die übrigen laufen weiter)
- Test: `php bin/console app:device:refresh-package-lists <name>` gegen LXC 104, danach ist das Datum in
  `/var/lib/apt/lists/` aktuell und es läuft kein `apt`-Prozess mehr (`ps -eo pid,etime,cmd | grep [a]pt`)
- Test: `php bin/console debug:scheduler` zeigt beide Einträge mit dem richtigen Abstand

### 1.4 Unit-Tests

- [x] `refreshPackageLists()`: Exit-Code 0 → Erfolg, Exit-Code ≠ 0 → Gerät zählt als fehlgeschlagen, die anderen
  Geräte laufen weiter
- Test: `php bin/phpunit` ist grün

## Phase 2: Auf dem lokalen Server lauffähig machen (inkl. Deployment)

### 2.1 Absichern, bevor die App im Netz steht

Nutzerentscheidung (29.11.2026): vorerst zurückgestellt, die App läuft nur im Heimnetz. **Spätestens vor 3.4/3.5**
(Buttons, die Aktionen auf den Geräten auslösen) erledigen.

- [ ] Alle Routen hinter den Login, nur die Login-Seite bleibt öffentlich (`access_control` in `security.yaml`)
- [ ] Mit `php bin/console debug:router` prüfen, welche URL zu welcher Seite gehört, vor allem `/`
- Test: in einem privaten Fenster führt jede URL außer dem Login zur Login-Seite

**Entscheidung (29.11.2026):** Docker, wie beim C#-Projekt. GitHub Actions baut ein Image und pusht es nach
`ghcr.io`, der Docker-Host auf Proxmox (192.168.1.8, Portainer) holt es per `updateRestart.sh`. Die Datenbank bleibt auf
LXC 104. Jeder Schritt wird in `docs/deployment.md` dokumentiert, damit er beim nächsten Mal nachlesbar ist.

### 2.2 Lokal entwickeln im Dev-Container (Anleitung: `docs/deployment.md`, Teil A)

Dev-Container wie in der Firma: `make docker-up`, Code live eingebunden, eigene lokale DB (Live-DB auf LXC 104 bleibt
unberührt). `Dockerfile` (Targets `dev`/`prod`), `compose.yaml`, `Makefile` und `bin/db-pull-live.sh` sind angelegt.

- [x] `make` installieren (`choco install make`), Terminal in PhpStorm auf Git Bash stellen
- [x] Alte Container aufräumen (`docker compose down --remove-orphans`), lokalen `php -S` beenden (Port 8000)
- [x] `make docker-init` (erstes Mal), danach täglich `make docker-up`, dazu `make fe-watch`
- [x] `make db-pull-live` (Live-Daten lokal)
- [x] Ordner `templates/Components` → `templates/components` (Linux unterscheidet Groß-/Kleinschreibung)
- [x] `make prod-test` (Test wie live auf `:8080`)
- Test: `http://localhost:8000` zeigt Login und Dashboard, Änderung an einem Template ist ohne Neustart sichtbar,
  `debug:scheduler` zeigt Europe/Berlin
- Doku: Abweichungen von der Anleitung in `docs/deployment.md` nachtragen

### 2.3 Compose-Datei für den Server

- [x] `compose.prod.yaml` mit zwei Diensten aus demselben Image: `app` (Port 8090) und `worker`
  (`messenger:consume scheduler_default --time-limit=3600 --memory-limit=128M`), beide `restart: unless-stopped`
- [x] Nur **ein** Worker für den Scheduler, sonst laufen die Jobs doppelt
- [x] Geheimnisse über `env_file: .env.prod.local` (Vorlage `.env.prod.example`), `APP_ENV=prod`, `SSH_PATH`
- [x] SSH-Key als `./ssh_key` (nur lesend), `/ssh_key` in `.gitignore`
- Test: `docker compose -f compose.prod.yaml config` ohne Fehler (echter Start erst in 2.5, wenn das Image auf ghcr.io
  liegt)
- [x] Doku: `docs/deployment.md` B1

### 2.4 Image per GitHub Actions bauen und nach GHCR pushen

- [x] Workflow `.github/workflows/docker.yml` (wie beim C#-Projekt): bei veröffentlichtem **Release** oder per Hand,
  Tags `:latest` + Release-Version, `target: prod`, Build-Cache
- [x] PHP-Version in `tests.yml` auf 8.5 (wie im Image)
- [x] Branch nach `main` mergen, dann ersten Release `v0.1.0` veröffentlichen
- Test: Actions *Docker Image* grün, unter „Packages“ erscheint `phpbackend` mit `latest` und `v0.1.0`
- [x] Doku: `docs/deployment.md` B2

### 2.5 Auf dem Docker-Host ausrollen

- [x] Alten GitHub-Token widerrufen, neuen (classic) nur mit `read:packages` angelegt, aus `Docker Proxmox.md` und
  `updateRestart.sh` entfernt (Obsidian-Doku aktualisiert)
  Anleitung Schritt für Schritt: `docs/deployment.md`, B3.

- [x] Release `0.1.0` erstellt, Workflow *Docker Image* baut
- [x] Update-Skript `deploy/updateRestart.sh` (pull → up → Migrationen → alte Images aufräumen)
- [x] Ordner `/opt/phpbackend` mit `compose.yaml` (= `compose.prod.yaml`), `.env.prod.local`, `updateRestart.sh`
- [x] Eigenen SSH-Schlüssel in `/opt/phpbackend` erzeugt, `ssh_key.pub` auf beiden Geräten in `authorized_keys`
- [x] `docker login ghcr.io -u miro1310`, erster Start, Dashboard unter `http://192.168.1.8:8090` erreichbar
- [x] `debug:scheduler` zeigt Europe/Berlin, `sync-ressource` läuft für beide Geräte
- [x] Worker-Healthcheck abgeschaltet (war immer „unhealthy“)
- [ ] Alte `docker login`-Zeile aus dem C#-`updateRestart.sh` entfernen (C#-Backend nach `csharpbackend/` umgezogen?)
- [x] sudoers-Regel für `phpbackend` auf dem Docker-LXC (für `refresh-package-lists` um 23:00), siehe
  `docs/geraet-anbinden.md` Schritt 5
- [x] Fix „Division by zero“ (`UsageBarColumn`, `> 0` statt `!== 0`) + Tests, als Release `0.1.1` ausrollen
- [x] Optional: `create_host_path: false` beim `ssh_key`-Volume, damit Docker bei fehlender Datei abbricht statt einen
  Ordner anzulegen
- Test: nach dem Neustart des Docker-LXC laufen beide Container wieder von selbst
- Test: Release `0.1.1` mit `updateRestart.sh` ausrollen → Fix ist online (prüft den kompletten Update-Ablauf)
- [x] Doku: `docs/deployment.md` B3 (Einrichtung, Update, Zurückrollen, Kontrolle, Fehlersuche)

## Phase 3: Funktionen

### 3.1 Geräteseite

- [ ] Liste aller Geräte
- [ ] Gerät hinzufügen und bearbeiten (Symfony Forms)
- Bis dahin Geräte auf dem Server per SQL anlegen

### 3.2 Weitere Geräte anbinden

- [ ] Jedes weitere Gerät **einmal** nach der Checkliste aus 1.2 einrichten (inkl. Upgrade-Regel)
- [ ] Gerät über die Geräteseite anlegen
- Test: `app:device:refresh-package-lists` läuft für alle Geräte ohne Fehler

### 3.3 Detailseite eines Geräts mit seinen Updates

- [ ] Updates und Ressource per Fetch-Join mitladen (Specification mit `leftJoin` + `addSelect`)
- Test: im Profiler unter Doctrine nur eine Abfrage, egal wie viele Updates

### 3.4 Buttons „Alles aktualisieren“ und „Dieses Gerät aktualisieren“ (Ressourcen + Updates)

- [ ] Messenger `async` nutzen (Transport ist in `messenger.yaml` schon angelegt)
- [ ] Message-Klassen + Handler, pro Gerät eine eigene Nachricht (Retry und Failure-Queue pro Gerät)
- [ ] Buttons nur per POST mit CSRF-Token
- [ ] Zweiter Worker für `async` (getrennt vom Scheduler-Worker)
- [ ] Schedule von `RunCommandMessage` auf dieselben Nachrichten umstellen (ggf. `RedispatchMessage` nach `async`)
- Test: Klick auf den Button antwortet sofort, kurz danach sind `updated_at` bzw. die Update-Liste aktuell

### 3.5 Gerät per Button upgraden (nur angemeldet)

- [ ] Nur angemeldet, nur POST, CSRF-Token
- [ ] Upgrade-Befehl aus 1.1 verwenden (sudoers-Regel ist auf den Geräten schon vorhanden), SSH-Timeout in PHP
  länger als das `timeout` auf dem Gerät
- [ ] Lock pro Gerät (Symfony Lock), damit nie zwei Upgrades oder Upgrade + Sync gleichzeitig laufen
- [ ] Status in der DB (pending / running / success / failed), danach Update-Liste neu einlesen
- Test: Upgrade auf einem Testgerät auslösen, Status wechselt bis „success“, Update-Liste ist danach leer

### 3.6 Hinweis: `full-upgrade` / `autoremove` von Hand auf dem Gerät nötig

Entscheidung: `full-upgrade` und `autoremove` laufen **nicht** über das Dashboard (können Pakete entfernen), sondern von
Hand auf dem Gerät. Das Dashboard zeigt nur an, **wann** das sinnvoll ist. Keine zusätzliche sudoers-Regel nötig.

Beides steht schon in der Ausgabe von `apt-get -s upgrade`, die der Sync ohnehin abruft (kein zusätzlicher Befehl):

- `The following packages have been kept back:` → `full-upgrade` sinnvoll
- `The following packages were automatically installed and are no longer required:` → `autoremove` möglich
- Ubuntu: `The following upgrades have been deferred due to phasing:` → **kein** Handlungsbedarf (Phased Updates
  kommen nach ein paar Tagen von selbst), nicht als „kept back“ zählen

- [ ] Befehl mit fester Sprache ausführen (`LC_ALL=C apt-get -s upgrade`), sonst ändern sich die Texte je nach Locale
- [ ] `AptUpgradeParser` um die drei Abschnitte erweitern (Paketnamen stehen eingerückt in den Zeilen danach)
- [ ] Ergebnis speichern (z. B. Listen oder Anzahl zurückgehaltener / überflüssiger Pakete am Gerät), Migration
- [ ] Hinweis in der Geräteliste bzw. auf der Detailseite, z. B. „2 Pakete zurückgehalten → `sudo apt full-upgrade`“
  und „3 Pakete überflüssig → `sudo apt autoremove`“
- Test: Parser-Tests mit echter Ausgabe als Testdaten (je ein Fall mit kept back, mit autoremove, mit phasing, ohne
  alles)
- Test: Auf LXC 104 nach dem Hinweis `full-upgrade` bzw. `autoremove` von Hand ausführen, nach dem nächsten Sync ist
  der Hinweis weg

## Später / im Hinterkopf

- [ ] Selbst-Update per Button aus dem Frontend (PhpBackend und C#-Backend): App verbindet sich per SSH als
  `phpbackend` mit dem Docker-LXC und ruft `sudo -n /opt/phpbackend/updateRestart.sh` auf.
  - sudoers auf dem Docker-LXC um eine Zeile ergänzen: `phpbackend ALL=(root) NOPASSWD: /opt/phpbackend/updateRestart.sh`
    (für das C#-Backend eine weitere Zeile mit dessen Skriptpfad)
  - Skript bleibt `root:root`, `chmod 755`, `/opt/phpbackend` für `phpbackend` nicht beschreibbar (sonst root über das
    Skript)
  - Skript losgelöst starten (`nohup … &` oder `systemd-run`), weil es den eigenen Container ersetzt
  - Nur nach Login, POST + CSRF (vorher 2.1 erledigen)
  - Alternative ohne Button: Watchtower aktualisiert automatisch, sobald ein neues Image auf ghcr.io liegt
- [ ] Bitwarden einrichten (Cloud, EU-Region, 2FA), dann GitHub-Token und SSH-Schlüssel aus dem lokalen Skript entfernen
  und nur noch dort aufbewahren. Ebenso `APP_SECRET`, DB-Passwörter (`LIVE_DB_PASSWORD`, `.env.prod.local`)
- [ ] Projekt evtl. ins WSL-Dateisystem umziehen (z. B. `~/projects/PhpBackend`): schnelleres Volume im Dev-Container,
  Dateiänderungen ohne Polling, `make` schon vorhanden. Nur sinnvoll, wenn das Projekt wirklich in WSL liegt (nicht
  unter `/mnt/c`). Makefile bleibt gleich

- [ ] Alternative für Container-Werte: Proxmox-API (`/nodes/<node>/lxc/<id>/status/current`)
- [ ] ID-Wachstum in `device_update` beobachten. Falls nötig: `bigint`, Abgleich statt delete+insert oder
  zusammengesetzter Schlüssel (`device_id`, `name`). **Kein** `TRUNCATE` (Daten nicht erreichbarer Geräte gingen
  verloren)
