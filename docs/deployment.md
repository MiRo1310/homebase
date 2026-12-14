# Docker: lokale Entwicklung und Deployment

Wie das Backend in Docker läuft: lokal in **Docker Desktop** als Dev-Container (Code live eingebunden, eigene
Datenbank) und live auf dem **Docker-Host im Homelab**. Wird Schritt für Schritt ergänzt (TODO Phase 2).

## Überblick

```
Lokal (Docker Desktop, compose.yaml)          Live (Docker-Host auf Proxmox, 192.168.1.8)
 ├─ app       Target dev, Code als Volume       ├─ app      Image ghcr.io/miro1310/phpbackend
 ├─ worker    nur bei Bedarf                    ├─ worker
 ├─ database  MySQL 8.0, lokale Daten           └─ Datenbank extern: LXC 104 (MySQL 8.0.41)
 └─ app-prod  Target prod, „Test wie live“
```

Ein `Dockerfile` mit mehreren **Targets**:

| Target | wofür | Code | Abhängigkeiten |
|---|---|---|---|
| `dev` | lokal entwickeln | per Volume aus dem Projektordner, Änderungen sofort sichtbar | Composer, Node/Yarn im Container, `composer install`/`yarn install` laufen beim Start |
| `prod` | Server (und `make prod-test`) | fest ins Image kopiert | ohne Dev-Pakete, Assets fertig gebaut |

`docker build .` ohne `--target` baut `prod` (die letzte Stufe), so baut es später auch GitHub Actions.

| Teil | Wo |
|---|---|
| Webserver + PHP | FrankenPHP (PHP und Webserver in einem) |
| Scheduler-Worker | Container `worker`, gleiches Image, anderer Befehl |
| Datenbank lokal | Container `database` (MySQL 8.0) |
| Datenbank live | LXC 104, MySQL 8.0.41 (Ubuntu 24.04) |
| SSH-Key für die Geräte | Datei auf dem Rechner/Host, nur lesend als Volume im Container |

---

## Teil A: Lokal entwickeln (Dev-Container + Makefile)

### Kurzfassung

```bash
make docker-init   # erstes Mal / nach git pull: bauen, starten, composer + yarn install, Live-Daten, Migrationen
make docker-up     # täglich: nur starten -> http://localhost:8000
make fe-watch      # Frontend-Watcher (zweites Terminal), beenden mit Strg+C
make help          # alle Befehle
```

### A1. Einmalig: Voraussetzungen

**Docker Desktop** läuft (`docker version` zeigt Client **und** Server).

**make installieren** (Windows hat es nicht), in einer **Admin-PowerShell**:

```powershell
choco install make
```

**Terminal: Git Bash, nicht PowerShell.** Das Makefile verwendet bash. In PhpStorm: Settings → Tools → Terminal →
Shell path: `C:\Program Files\Git\bin\bash.exe`, danach ein **neues** Terminal-Tab öffnen. Im PhpStorm-Terminal
funktionieren auch interaktive Befehle (`make docker-shell`, `make db-pull-live`). Im separaten Git-Bash-Fenster
(mintty) kann bei interaktiven Docker-Befehlen `the input device is not a TTY` kommen, dann `winpty` davorsetzen oder
das PhpStorm-Terminal nutzen.

Warum nicht PowerShell: Dort findet Windows für `bash` zuerst `C:\Windows\System32\bash.exe`, das ist das bash von
**WSL**. Alles im Makefile, was eine Shell braucht (z. B. `bin/db-pull-live.sh`), liefe dann in WSL, wo Docker nicht
erreichbar ist (`failed to connect to the docker API at unix:///var/run/docker.sock`). Einfache Befehle wie
`docker compose …` funktionieren dagegen auch aus PowerShell, deshalb fällt der Fehler erst mitten in `docker-init` auf.

- Test: `which bash` zeigt `/usr/bin/bash` (nicht `System32`)
- Test: `make help` zeigt die Liste der Befehle

**Live-DB-Passwort hinterlegen** (für `make docker-init` ohne Eingaben), in `.env.local` (steht in `.gitignore`):

```
LIVE_DB_PASSWORD="…"
```

Fehlt der Eintrag, fragt `make docker-init` nach dem Passwort. Details in A6.

### A2. Starten

**Beim ersten Mal und immer, wenn sich etwas „unter der Haube“ geändert hat:**

```bash
make docker-init
```

1. Dev-Image bauen (falls nötig) und `database` + `app` starten, warten bis beide bereit sind
2. `composer install` im Container
3. `yarn install` im Container
4. Live-Daten holen: `make db-pull-live ARGS=-y` (**ohne Rückfrage**, die lokale DB wird überschrieben, siehe A6)
5. `doctrine:migrations:migrate`

Reihenfolge 4 → 5 ist wichtig: Der Dump bringt den Migrationsstand von live mit (Tabelle
`doctrine_migration_versions`), die Migrationen ergänzen danach nur, was lokal neuer ist. Andersherum würde der Dump
frisch angewendete Migrationen wieder überschreiben.

Wann `docker-init` statt `docker-up`: erster Start, nach `git pull`, nach Änderungen an `composer.json`/`composer.lock`,
`package.json`/`yarn.lock` oder am `Dockerfile`, nach neuen Migrationen. Achtung: `docker-init` ersetzt die lokale DB **jedes Mal** durch den Live-Stand.
Lokale Testdaten sollen deshalb später über Fixtures kommen, nicht von Hand in der lokalen DB gepflegt werden.

**Täglich:**

```bash
make docker-up
```

Startet nur die Container. Die Abhängigkeiten liegen in den Docker-Volumes und bleiben zwischen den Starts erhalten.

Danach läuft die App unter **`http://localhost:8000`**. Der erste `docker-init` dauert länger (Image bauen,
Abhängigkeiten herunterladen), danach geht es schnell.

Frontend-Watcher in einem zweiten Terminal:

```bash
make fe-watch
```

- Test: `http://localhost:8000` zeigt die Login-Seite
- Test: eine Tailwind-Klasse in einem Template ändern, Seite neu laden → Änderung ist ohne Neustart sichtbar
- Test: `make docker-shell`, dann `php bin/console debug:scheduler` → Zeiten in Europe/Berlin (`+0100`, nicht `+0000`)

### A3. Die wichtigsten Befehle

| Befehl | Was |
|---|---|
| `make docker-init` | erstes Mal / nach `git pull`: bauen, starten, Abhängigkeiten, Live-Daten, Migrationen |
| `make docker-up` | täglich: nur starten |
| `make docker-down` | alles stoppen, Daten bleiben erhalten |
| `make docker-shell` | Shell im App-Container: dort `php bin/console …`, `composer …`, `yarn …` |
| `make docker-logs` | Logs der App verfolgen |
| `make docker-build` | Dev-Image neu bauen (nach Änderungen am `Dockerfile`) |
| `make fe-watch` | Frontend-Watcher |
| `make migrate` / `make migration` | Migrationen ausführen / neue Migration erzeugen |
| `make db-shell` | MySQL-Konsole der lokalen DB |
| `make db-pull-live` | lokale DB mit dem Live-Stand überschreiben, mit Rückfrage (A6). Ohne Rückfrage: `make db-pull-live ARGS=-y` |
| `make test` / `make phpstan` | PHPUnit / PHPStan im Container |
| `make worker-up` / `make worker-down` | Scheduler-Worker starten/stoppen (A7) |
| `make prod-test` / `make prod-test-down` | Test wie live mit dem prod-Image (A8) |

Alle Ziele mit Beschreibung: `make help`. Neue Befehle kommen ins `Makefile`, Kommentar nach `##` erscheint in der Hilfe.

### A4. Aufbau

#### `Dockerfile`

| Stufe | Inhalt |
|---|---|
| `assets` | Node 22, `yarn install` + `yarn build` → `public/build/` (nur für prod) |
| `base` | FrankenPHP mit PHP 8.5, Erweiterungen `pdo_mysql intl opcache zip gmp`, Zeitzone `Europe/Berlin`, Composer, `SERVER_NAME=:80` |
| `dev` | `base` + git/unzip, Node/Yarn (aus dem offiziellen Node-Image kopiert), `php.ini-development`, `APP_ENV=dev`. **Kein Code** im Image |
| `prod` | `base` + `php.ini-production`, Code, gebaute Assets, `composer install --no-dev`, `cache:clear` |

Wichtige Details:

| Zeile | Warum |
|---|---|
| `date.timezone=Europe/Berlin` | PHP ignoriert die Variable `TZ`, die Zeitzone muss in die `php.ini`, sonst rechnet der Scheduler in UTC |
| `gmp` | phpseclib (SSH) rechnet damit viel schneller |
| `WATCHPACK_POLLING=true` (dev) | Dateiänderungen von Windows kommen im Container nicht als Ereignis an, Webpack fragt deshalb regelmäßig ab |
| `COREPACK_ENABLE_DOWNLOAD_PROMPT=0` (dev) | Yarn wird ohne Rückfrage bereitgestellt |
| `composer dump-env prod` (prod) | Werte aus `.env` werden vorab kompiliert. Variablen aus Compose haben trotzdem Vorrang |

#### `compose.yaml`

| Teil | Warum |
|---|---|
| `x-app: &app-common` + `<<: *app-common` | YAML-Anker: gemeinsame Einstellungen von `app` und `worker` stehen nur einmal da |
| `.:/app` | der Projektordner liegt live im Container, PHP-Änderungen wirken sofort |
| `vendor`, `node_modules`, `var` als eigene Volumes | viele kleine Dateien über die Windows-Grenze sind sehr langsam. Diese Ordner liegen deshalb nur im Container (siehe A9) |
| `environment` | echte Umgebungsvariablen haben in Symfony **Vorrang** vor `.env`/`.env.local`. Dadurch stört die `.env.local` auf dem eigenen Rechner nicht |
| `database:3306` in `DATABASE_URL` | Container erreichen sich über den **Dienstnamen** |
| `"3307:3306"` | von außen (PhpStorm) auf Port 3307, damit es nicht mit einem lokalen MySQL auf 3306 kollidiert |
| `healthcheck` + `service_healthy` | `app` startet erst, wenn MySQL bereit ist |
| `profiles: [worker]`, `profiles: [prod-test]` | starten nur, wenn ausdrücklich verlangt (`make worker-up`, `make prod-test`) |
| SSH-Key `:ro` | nur lesend, `SSH_PATH` zeigt auf den Pfad **im** Container |

#### `Makefile`

- `SHELL := bash`: Befehle laufen in bash (deshalb Git Bash)
- Variablen übergeben statt Argumente: `make db-pull-live ARGS=-y`, im Ziel steht `bash bin/db-pull-live.sh $(ARGS)`.
  Ohne `ARGS` ist die Variable leer
- Ein Ziel ruft ein anderes mit `$(MAKE) <ziel>` auf. `$(MAKE)` ist eine eingebaute Variable (Pfad zum laufenden
  `make`), `COMPOSE`, `EXEC`, `CONSOLE` sind eigene Variablen oben im Makefile
- `export MSYS_NO_PATHCONV := 1`: Git Bash würde Linux-Pfade wie `/app` sonst in Windows-Pfade umschreiben, bevor sie
  bei Docker ankommen
- Einrückung in Makefiles muss ein **Tab** sein, keine Leerzeichen

### A5. Zugangsdaten der lokalen Datenbank

| | vom eigenen Rechner (PhpStorm, HeidiSQL …) | aus den Containern |
|---|---|---|
| Host | `localhost` | `database` |
| Port | **`3307`** | `3306` |
| Datenbank | `phpbackend` (klein!) | `phpbackend` |
| Benutzer / Passwort | `app` / `app` | `app` / `app` |
| root-Passwort | `root` | `root` |

Ohne Datenbank-Tool: `make db-shell`.

Live heißt die DB `phpBackend` (großes B). MySQL unter Linux unterscheidet Groß-/Kleinschreibung bei Datenbanknamen.

### A6. Datenbank füllen

**Normalfall:** `make docker-init` holt die Live-Daten automatisch (A2). Die lokale DB entspricht danach immer dem
Live-Stand. Für lokale Testdaten sind später **Fixtures** vorgesehen.

**Variante 1, Live-Daten kopieren (`bin/db-pull-live.sh`):**

```bash
make db-pull-live            # mit Rückfrage
make db-pull-live ARGS=-y    # ohne Rückfrage (so ruft es docker-init auf)
```

Das Skript

1. fragt nach einer Bestätigung (außer mit `-y`),
2. liest das Passwort aus `LIVE_DB_PASSWORD` in `.env.local`, fehlt es dort, fragt es nach (`read -s`),
3. startet die lokale DB, falls nötig,
4. leert sie (`DROP DATABASE` + `CREATE DATABASE`), damit keine alten Tabellen übrig bleiben,
5. führt `mysqldump` **im Container `database`** aus und spielt den Dump direkt ein, ohne Zwischendatei.

Passwort in `.env.local`:

```
LIVE_DB_PASSWORD="…"
```

| Detail | Warum |
|---|---|
| `${1:-}` statt `$1` | wegen `set -u` würde ein fehlendes Argument sonst einen Fehler werfen |
| nur die eine Zeile aus `.env.local` (`grep` + `cut -d= -f2-`) | `source .env.local` wäre heikel, dort stehen auch Werte mit Sonderzeichen (`DATABASE_URL`). `-f2-` behält ein `=` im Passwort |
| `tr -d '"\r'` | Anführungszeichen und das Windows-Zeilenende entfernen, sonst hängt ein unsichtbares `\r` am Passwort und die Anmeldung schlägt fehl |
| `\|\| true` | findet `grep` nichts, bricht das Skript sonst wegen `set -e`/`pipefail` ab, statt nach dem Passwort zu fragen |
| `mysqldump` im Container | kein MySQL-Client auf Windows nötig, der Container erreicht LXC 104 im LAN |
| Passwort als `MYSQL_PWD` in den Container (`-e MYSQL_PWD`) | steht nicht in der Befehlszeile |
| `--single-transaction` | konsistenter Stand, ohne die Live-DB zu sperren |
| `--no-tablespaces` | sonst verlangt MySQL 8 das Recht `PROCESS` |
| `pipefail` | schlägt `mysqldump` fehl, gibt es einen Fehler statt still einer leeren DB |

Andere Quelle: `LIVE_USER=readonly make db-pull-live` (ebenso `LIVE_HOST`, `LIVE_DATABASE`).

**Wichtig:**

- Die lokale DB wird **komplett ersetzt**, auch `doctrine_migration_versions`. Neuere lokale Migrationen danach mit
  `make migrate` ausführen (macht `docker-init` automatisch).
- Danach sind **alle echten Geräte** lokal eingetragen, den Worker nur bewusst starten (A7).
- Das Passwort steht im Klartext in `.env.local` (nicht im Git). Deshalb besser als `michael` (hat sudo auf dem Gerät)
  ein eigener Benutzer auf LXC 104, der nur lesen darf:
  `GRANT SELECT, SHOW VIEW, TRIGGER, LOCK TABLES ON phpBackend.* TO 'readonly'@'192.168.1.%'`, dann
  `LIVE_USER=readonly` verwenden.

- Test: mit Eintrag in `.env.local` läuft `make docker-init` ohne jede Eingabe durch, danach zeigt PhpStorm auf
  `localhost:3307` dieselben Geräte/Benutzer wie live
- Test: Eintrag auskommentiert → das Skript fragt wieder nach dem Passwort
- Test: `make db-pull-live` (ohne `ARGS`) fragt nach `j/n`, mit `n` bleibt die lokale DB unverändert

**Variante 2, Benutzer von Hand:**

```bash
make docker-shell
php bin/console security:hash-password
```

Hash per SQL eintragen (`user` ist in MySQL ein reserviertes Wort, deshalb Backticks, Spalten vorher mit
``DESCRIBE `user`;`` prüfen):

```sql
INSERT INTO `user` (email, hashed_password, roles) VALUES ('ich@example.com', '<hash>', '["ROLE_USER"]');
```

Gerät eintragen siehe [Neues Gerät anbinden](geraet-anbinden.md#9-gerät-im-backend-anlegen).

### A7. Worker lokal

```bash
make worker-up      # starten
make worker-logs    # zusehen
make worker-down    # stoppen
```

Startet bei `make docker-init`/`make docker-up` **nicht** mit. Der Worker verbindet sich mit denselben **echten Geräten** wie der
Live-Worker. Laufen beide, holen sie doppelt Werte, und um 23:00 laufen zwei `apt-get update` gleichzeitig (APT-Lock).

### A8. Test wie live (prod-Image lokal)

Vor dem Pushen prüfen, ob das prod-Image funktioniert (Code fest eingebaut, `APP_ENV=prod`, ohne Dev-Pakete):

```bash
make prod-test        # -> http://localhost:8080
make prod-test-down
```

Nutzt die lokale DB. Fehler im prod-Modus stehen nicht auf der Seite, sondern im Log:
`docker compose logs app-prod` bzw. `docker compose exec app-prod tail -n 50 var/log/prod.log`.

### A9. PhpStorm und `vendor/`

`vendor/` und `node_modules/` liegen in Docker-Volumes, **nicht** im Projektordner auf Windows. Für die
Autovervollständigung in PhpStorm zwei Möglichkeiten:

- **Einfach:** auf dem eigenen Rechner zusätzlich ab und zu `composer install` ausführen, dann kennt PhpStorm die
  Klassen. Wird von den Containern nicht benutzt.
- **Sauber:** PHP-Interpreter auf den Container umstellen: Settings → PHP → CLI Interpreter → `…` → `+` → *From Docker,
  Vagrant, VM…* → Docker Compose, Service `app`. PhpStorm liest `vendor/` dann aus dem Container.

### A10. Die `.env.local`

Im Container ist sie dank der Variablen aus `compose.yaml` egal. Sie wird nur noch gebraucht, wenn auf dem eigenen
Rechner ohne Docker etwas laufen soll (z. B. PhpStorm-Tools). Dann auf die lokale DB zeigen lassen:

```
DATABASE_URL="mysql://app:app@127.0.0.1:3307/phpbackend?serverVersion=8.0.41&charset=utf8mb4"
```

---

## Teil B: Live auf dem Docker-Host

### B1. Compose-Datei für den Server (`compose.prod.yaml`)

Liegt im Repository und wird auf den Host kopiert (z. B. nach `/opt/phpbackend`). Daneben liegen nur auf dem Host:

```
/opt/phpbackend/
 ├─ compose.prod.yaml      aus dem Repository
 ├─ .env.prod.local        Geheimnisse, Vorlage: .env.prod.example (nie ins Git)
 └─ ssh_key                privater SSH-Key für die Geräte
```

Unterschiede zur lokalen `compose.yaml`:

| Lokal | Server | Warum |
|---|---|---|
| `build:` (Target `dev`) | `image: ghcr.io/miro1310/phpbackend:latest` | der Server baut nicht, GitHub Actions baut, der Host holt nur |
| Code als Volume, Volumes für `vendor`/`node_modules`/`var` | keine | Code und Abhängigkeiten stecken fest im prod-Image |
| Dienst `database` | keiner | live ist die DB auf LXC 104 |
| Werte direkt in `environment:` | `env_file: .env.prod.local` | echte Geheimnisse (`APP_SECRET`, DB-Passwort) gehören nicht ins Repository |
| `worker` mit Profil | `worker` immer an | live soll der Scheduler laufen. Nur **ein** Worker, sonst laufen Jobs doppelt |
| `restart` nur beim Worker | `restart: unless-stopped` bei beiden | startet nach Absturz und nach Neustart des Hosts wieder |
| SSH-Key `C:/Users/…` | `./ssh_key`, lange Schreibweise mit `create_host_path: false` | Pfad auf dem Linux-Host, neben der Compose-Datei. Fehlt die Datei, bricht `docker compose up` mit `bind source path does not exist` ab, statt still einen leeren Ordner anzulegen |
| Port 8000 | **8090** | auf dem Docker-Host belegt: 3306, 5095 (C#-Backend), 9443 (Portainer). Anderer Port: `APP_PORT=… docker compose -f compose.prod.yaml up -d` |

`.env.prod.local` aus der Vorlage `.env.prod.example`:

```
APP_SECRET=<langer Zufallswert, z. B. openssl rand -hex 32>
DATABASE_URL=mysql://BENUTZER:PASSWORT@192.168.1.215:3306/phpBackend?serverVersion=8.0.41&charset=utf8mb4
MESSENGER_TRANSPORT_DSN=doctrine://default?auto_setup=0
```

Sonderzeichen im DB-Passwort müssen in der URL kodiert werden (z. B. `@` → `%40`).

- Test: `docker compose -f compose.prod.yaml config` meldet keinen Fehler (dafür müssen `.env.prod.local` und
  `ssh_key` existieren)

### B2. Image per GitHub Actions (`.github/workflows/docker.yml`)

Gleicher Aufbau wie beim C#-Projekt (`BackendServer/.github/workflows/ghcr.yml`).

**Auslöser:**

- **Release veröffentlichen** auf GitHub: Repository → Releases → *Draft a new release* → Tag z. B. `v1.0.0` →
  *Publish release*. So wird bewusst entschieden, wann eine neue Version live geht (nicht jeder Push auf `main`).
- **Per Hand:** Actions → *Docker Image* → *Run workflow* (baut nur `:latest`).

**Ablauf:**

1. Checkout
2. Anmeldung bei `ghcr.io` mit dem eingebauten `GITHUB_TOKEN` (kein eigener Token nötig, dafür
   `permissions: packages: write`)
3. Buildx einrichten (für den Build-Cache)
4. Tags bestimmen: immer `:latest`, bei einem Release zusätzlich die Version (`:v1.0.0`)
5. Image mit `target: prod` bauen und pushen, Cache von GitHub (`type=gha`) nutzen

| Detail | Warum |
|---|---|
| `ghcr.io/miro1310/phpbackend` klein geschrieben | ghcr.io verlangt kleine Namen (der GitHub-Name ist `MiRo1310`) |
| zusätzlicher Versions-Tag | geht ein Update schief, auf dem Host gezielt zur vorherigen Version zurück: in `compose.prod.yaml` `:latest` durch z. B. `:v1.0.0` ersetzen |
| `cache-from`/`cache-to: type=gha` | unveränderte Schritte (z. B. `yarn install`, PHP-Erweiterungen) werden nicht jedes Mal neu gebaut |
| `target: prod` | ist ohnehin die letzte Stufe, so aber eindeutig |

**Wo liegt das Image?** GitHub-Profil → *Packages* → `phpbackend`. Ein neues Package ist standardmäßig **privat**,
der Docker-Host braucht deshalb eine Anmeldung bei `ghcr.io` (B3).

- Test: Release `v0.1.0` veröffentlichen → unter Actions läuft *Docker Image* grün durch → unter *Packages* erscheint
  `phpbackend` mit den Tags `latest` und `v0.1.0`

Die Tests (`tests.yml`) laufen weiter bei jedem Push, PHP-Version dort wie im Image: 8.5.

### B3. Docker-Host einrichten und ausrollen

Gleicher Ablauf wie beim C#-Projekt (siehe Obsidian `Proxmox Container/Docker Proxmox.md`), aber in einem
**eigenen Ordner**. Der Ordnername ist der Compose-Projektname, so kommen sich die beiden Projekte nicht in die Quere,
und jedes wird unabhängig aktualisiert.

```
/opt/docker-compose/          C#-Backend (wie bisher, eigenes updateRestart.sh)
/opt/phpbackend/              dieses Projekt
 ├─ compose.yaml              Inhalt von compose.prod.yaml
 ├─ .env.prod.local           aus .env.prod.example, chmod 600
 ├─ ssh_key                   eigener Schlüssel des Hosts für die Geräte, chmod 600
 ├─ ssh_key.pub
 └─ updateRestart.sh          aus deploy/updateRestart.sh
```

Alles als root auf dem Docker-Host (192.168.1.8). Das ist in Ordnung: Wer Docker bedienen darf, hat ohnehin praktisch
root-Rechte. Wichtig sind SSH nur per Schlüssel und ein unprivilegierter LXC.

#### Einmalig einrichten

**1. Ordner und Dateien**

```bash
mkdir -p /opt/phpbackend && cd /opt/phpbackend
nano compose.yaml            # Inhalt von compose.prod.yaml
nano .env.prod.local         # Inhalt von .env.prod.example, Werte eintragen
nano updateRestart.sh        # Inhalt von deploy/updateRestart.sh
chmod 600 .env.prod.local
chmod +x updateRestart.sh
```

**2. SSH-Schlüssel des Hosts für die Geräte**

> ⚠️ **Der private Schlüssel muss im Projektordner liegen: `/opt/phpbackend/ssh_key`**, nicht in `~/.ssh/`.
> `compose.yaml` bindet ihn mit `./ssh_key` ein, also relativ zum Projektordner. Fehlt die Datei dort, legt Docker
> beim Erstellen des Containers an dieser Stelle einen **leeren Ordner** an, und der Worker meldet
> `Is a directory` / `Unable to read key`.
>
> Warum nicht `~/.ssh/`: Der Schlüssel gehört der Anwendung, nicht einem Benutzer. So liegt alles zum Projekt in einem
> Ordner (sichern, umziehen), und der persönliche Schlüssel von root bleibt getrennt. Wer ihn trotzdem unter
> `/root/.ssh/` haben will, muss die Volume-Zeile anpassen, z. B. `- /root/.ssh/phpbackend_key:/run/secrets/ssh_key:ro`.
>
> Nicht verwechseln: `/home/phpbackend/.ssh/authorized_keys` ist der **Linux-Benutzer** `phpbackend`. Dorthin kommt nur
> die **öffentliche** Zeile aus `ssh_key.pub` (weil der Docker-LXC selbst als Gerät eingetragen ist), nie der private
> Schlüssel.

Eigener Schlüssel statt des persönlichen: der persönliche bleibt auf dem eigenen Rechner, und beide lassen sich
getrennt widerrufen (jeweils nur die eine Zeile in `authorized_keys` löschen).

```bash
cd /opt/phpbackend
ssh-keygen -t ed25519 -f ssh_key -N "" -C "phpbackend@docker-host"
chmod 600 ssh_key
cat ssh_key.pub
```

`-N ""` = keine Passphrase (das Backend kann keine eintippen), deshalb ist `chmod 600` umso wichtiger.

Die Ausgabe von `cat ssh_key.pub` auf **jedem Gerät** als **zusätzliche Zeile** in die `authorized_keys` des
Backend-Benutzers eintragen (der Benutzer aus der Spalte `username` in `device`, bei LXC 104 `michael`:
`/home/michael/.ssh/authorized_keys`). Der eigene Schlüssel bleibt darüber stehen, beide funktionieren unabhängig.
Siehe auch [Neues Gerät anbinden](geraet-anbinden.md).

- Test: `ssh -i /opt/phpbackend/ssh_key michael@192.168.1.215 "sudo -n -l"` zeigt die beiden `apt-get`-Regeln ohne
  Passwortabfrage

**3. Anmeldung bei ghcr.io**

Das Package ist privat, der Host braucht eine Anmeldung. Dafür gibt es einen GitHub-Token (classic) nur mit
`read:packages`, er steht im Passwort-Manager, nicht in Dateien.

```bash
docker login ghcr.io -u miro1310      # bei "Password" den Token eingeben, Benutzername klein
```

Docker merkt sich das (`~/.docker/config.json`), das Update-Skript enthält **keinen** Token. Gilt auch für das
C#-Backend.

**4. Erster Start**

```bash
cd /opt/phpbackend
docker compose config         # Test: keine Fehler
bash updateRestart.sh
```

#### Update nach einem neuen Release

1. Auf GitHub ein Release veröffentlichen (B2), warten, bis *Docker Image* unter Actions grün ist
2. Auf dem Host:

   ```bash
   bash /opt/phpbackend/updateRestart.sh
   ```

Das Skript (`deploy/updateRestart.sh`):

| Schritt | Warum |
|---|---|
| `docker compose pull` | neues `:latest` von ghcr.io holen |
| `docker compose up -d --wait app` | `app` mit dem neuen Image starten und warten, bis er bereit ist |
| `docker compose up -d worker` | Worker ebenfalls neu starten (hat sonst noch den alten Code) |
| `doctrine:migrations:migrate` im Container | Live-DB auf den neuen Stand bringen. Bewusst hier und nicht automatisch beim Start: Ein Fehler fällt sofort auf, vorher ist ein Backup möglich |
| `docker image prune -f` | alte Images aufräumen, sonst läuft die Platte mit der Zeit voll |
| `set -e` | bricht beim ersten Fehler ab, statt mit halbem Update weiterzumachen |

**Zurück zur vorherigen Version:** in `compose.yaml` `:latest` durch die alte Version ersetzen (z. B. `:0.1.0`), dann
`docker compose up -d`. Achtung: Migrationen werden dabei **nicht** zurückgedreht.

#### Kontrolle

```bash
cd /opt/phpbackend
docker compose ps                     # beide Container "Up", app "healthy"
docker compose logs -f worker         # Worker arbeitet die Schedules ab
docker compose exec app php bin/console debug:scheduler
```

- Test: `http://192.168.1.8:8090` zeigt das Dashboard mit den Live-Daten
- Test: nach spätestens 20 Minuten hat sich `updated_at` in `device_resource` geändert (Worker läuft)
- Test: nach einem Neustart des Docker-LXC laufen beide Container wieder von selbst

**Nur EIN Worker:** Läuft lokal gleichzeitig `make worker-up`, arbeiten zwei Worker mit denselben Geräten (doppelte
Abfragen, APT-Lock um 23:00). Lokal deshalb den Worker nur bewusst starten.

### B4. Spickzettel: Befehle auf dem Docker-Host

Alles als root in `/opt/phpbackend` (`cd /opt/phpbackend`). Gleiche Liste im Obsidian-Vault unter
`Proxmox Container/PhpBackend Docker.md`.

**Update und Container**

| Was | Befehl |
|---|---|
| Update nach einem Release | `bash updateRestart.sh` |
| Status | `docker compose ps` |
| Logs App / Worker | `docker compose logs -f app` / `docker compose logs -f worker` |
| `.env.prod.local` geändert | `docker compose up -d --force-recreate` |
| `ssh_key` **neu angelegt** (gelöscht + neu erzeugt) | `docker compose up -d --force-recreate` |
| Konfiguration prüfen | `docker compose config` |
| Shell im Container | `docker compose exec app bash` |

Warum `--force-recreate` und nicht `restart`: Die Env-Datei wird nur beim **Erstellen** eines Containers gelesen. Und
einzeln eingebundene Dateien (`./ssh_key`) bindet Docker als konkrete Datei, nicht über den Namen: wird sie gelöscht
und neu angelegt, sieht der laufende Container noch die alte. Wird nur der Inhalt überschrieben, reicht nichts.

**Symfony im Container**

| Was | Befehl |
|---|---|
| Zeitplan prüfen (Zeiten mit `+0100`) | `docker compose exec app php bin/console debug:scheduler` |
| Sync von Hand | `docker compose exec app php bin/console app:device:sync-resource` |
| Paketlisten von Hand | `docker compose exec app php bin/console app:device:refresh-package-lists` |
| Updates von Hand | `docker compose exec app php bin/console app:device:sync-updates` |
| Migrationen | `docker compose exec app php bin/console doctrine:migrations:migrate --no-interaction` |
| Welche Werte kommen an? | `docker compose exec app printenv APP_SECRET` (bzw. andere Variable) |
| prod-Log | `docker compose exec app tail -n 50 var/log/prod.log` |
| Login-Benutzer anlegen | siehe unten |

**Login-Benutzer anlegen**

Ohne Benutzer kann sich niemand anmelden, und die Admin-Buttons (Update, Upgrade) sind nicht sichtbar. Angelegt wird
mit dem Command `app:user:add <email> <passwort> [rolle]`, entweder direkt:

```bash
cd /opt/phpbackend
 docker compose exec app php bin/console app:user:add <email> '<passwort>' ROLE_ADMIN
```

oder in einer Shell im Container:

```bash
cd /opt/phpbackend
docker compose exec app bash                       # Shell im Container (Debian-Image, daher bash)
 php bin/console app:user:add <email> '<passwort>' ROLE_ADMIN
exit                                               # oder Strg+D
```

- Rolle weglassen → `ROLE_USER`. Für die Admin-Buttons `ROLE_ADMIN` (bekommt `ROLE_USER` automatisch dazu)
- Passwort in **einfache** Anführungszeichen, sonst wertet die Shell `$`, `!` usw. aus
- **Passwort landet in der Bash-History.** Deshalb ein **Leerzeichen vor** den Befehl (wie oben): bei
  `HISTCONTROL=ignoreboth` bzw. `ignorespace` (prüfen: `echo $HISTCONTROL`) wird er nicht gespeichert. Sonst danach
  `history` → `history -d <nummer>`. Die History im Container verschwindet erst, wenn der Container neu erstellt wird
- Vorher prüfen, ob der Command im laufenden Release enthalten ist: `docker compose exec app php bin/console list app`
- Später sauberer: Passwort im Command verdeckt abfragen (`SymfonyStyle::askHidden()`) statt als Argument

**SSH-Schlüssel des Hosts (neu) erzeugen**

```bash
cd /opt/phpbackend
rm -f ssh_key ssh_key.pub
ssh-keygen -t ed25519 -f ssh_key -N "" -C "phpbackend-worker@docker-lxc"
chmod 600 ssh_key
cat ssh_key.pub                                # Zeile auf jedem Gerät in authorized_keys ergänzen
docker compose up -d --force-recreate          # neue Datei -> Container neu erstellen
```

- Schlüssel **im Projektordner `/opt/phpbackend`** erzeugen (deshalb das `cd` davor), **nicht** in `~/.ssh/`. Sonst
  fehlt `./ssh_key`, und Docker legt dafür einen leeren Ordner an (`Is a directory`)
- Schlüssel immer **direkt auf dem Host erzeugen**, nicht von Windows hineinkopieren. Beim Kopieren entstehen leicht
  Windows-Zeilenenden oder umgebrochene Zeilen → `Load key "ssh_key": error in libcrypto`
- `-C` ist nur ein Kommentar (Beschriftung in `authorized_keys`), kein Benutzer
- Unter root erzeugen ist richtig: Datei gehört root, `chmod 600`, der Container läuft als root und kann sie lesen
- Der Container braucht nur den **privaten** Schlüssel (`SSH_PATH`), der öffentliche gehört auf die Geräte

**Prüfen, ob ein Gerät den Schlüssel akzeptiert**

```bash
ssh -i ssh_key michael@192.168.1.215 "echo ok"             # -> ok, ohne Passwort
ssh -i ssh_key michael@192.168.1.215 "sudo -n -l"          # -> die beiden apt-get-Regeln
docker compose exec app head -1 /run/secrets/ssh_key       # -> -----BEGIN OPENSSH PRIVATE KEY-----
```

| Meldung | Bedeutung |
|---|---|
| `Permissions 0644 for 'ssh_key' are too open` | `chmod 600 ssh_key` (phpseclib im Worker ist das egal, `ssh` nicht) |
| `Load key "ssh_key": error in libcrypto` | Datei ist kein gültiger privater Schlüssel → neu erzeugen |
| Passwortabfrage | `ssh_key.pub` fehlt in der `authorized_keys` des Benutzers auf dem Gerät |
| Worker: `Error login, check user` | eine der drei Ursachen darüber, oder der Container sieht noch den alten Schlüssel (`--force-recreate`) |

**Auf den Geräten** (Benutzer aus der Spalte `username` in `device`): Zeile aus `ssh_key.pub` **zusätzlich** in
`/home/<benutzer>/.ssh/authorized_keys`. Rechte: `.ssh` 700, `authorized_keys` 600, beide gehören dem Benutzer.

**Anmeldung bei ghcr.io:** Das Package ist privat, der Host braucht eine Anmeldung. Dafür gibt es einen GitHub-Token
(classic) nur mit `read:packages`, er steht im Passwort-Manager, nicht in Dateien. Auf dem Host einmal
`docker login ghcr.io -u miro1310`, Docker merkt sich das. Das Update-Skript enthält **keinen** Token.
Migrationen laufen live zunächst bewusst im Update-Skript, damit ein Fehler sofort auffällt und vorher ein Backup
möglich ist.

---

## Fehlersuche

| Problem | Ursache / Lösung |
|---|---|
| `make: command not found` | `choco install make` in einer **Admin**-PowerShell, Terminal neu öffnen |
| `choco install make`: `Unable to obtain lock file access` / `Zugriff verweigert` | PowerShell lief nicht als Administrator. Als Admin öffnen, Lock-Datei aus der Meldung unter `C:\ProgramData\chocolatey\lib\` löschen, erneut installieren |
| `failed to connect to the docker API at unix:///var/run/docker.sock` | `make` wurde aus PowerShell gestartet, `bash` war das WSL-bash. Aus Git Bash aufrufen (A1), `which bash` → `/usr/bin/bash` |
| `db-pull-live` fragt trotz Eintrag in `.env.local` nach dem Passwort | Name falsch geschrieben (`LIVE_DB_PASSWORD`), Zeile auskommentiert oder mit Leerzeichen vor dem Namen |
| `db-pull-live` fragt trotz `ARGS=-y` nach `j/n` | `-y` kommt nicht an: im Makefile `$(ARGS)` hinter dem Skriptaufruf prüfen |
| `make` meldet `missing separator` | im Makefile Leerzeichen statt Tab vor einem Befehl |
| `the input device is not a TTY` | im mintty-Fenster: `winpty` davor, oder PhpStorm-Terminal nutzen |
| Pfade wie `C:/Program Files/Git/app` in Fehlermeldungen | Git Bash hat einen Pfad umgeschrieben, `MSYS_NO_PATHCONV=1` fehlt |
| Seite unter `:8000` zeigt Fehler zu fehlenden Klassen/`vendor/autoload.php` | Abhängigkeiten fehlen: `make docker-init` (oder nur `make composer-install`) |
| Fehler zu fehlenden Tabellen/Spalten nach `git pull` | neue Migrationen: `make docker-init` (oder nur `make migrate`) |
| Watcher bemerkt Änderungen nicht | `WATCHPACK_POLLING=true` fehlt im Dev-Image, `make docker-build` |
| Fehler 500 (prod, `:8080`) | prod zeigt keine Details: `docker compose logs app-prod` bzw. `var/log/prod.log` im Container |
| `SQLSTATE[HY000] [2002] Connection refused` | in `DATABASE_URL` steht `localhost` statt `database`, oder MySQL ist noch nicht bereit |
| `Access denied for user 'app'@'%' to database 'phpBackend'` | lokal heißt die DB `phpbackend` (klein) |
| Seite ohne CSS/JS (prod) | Stufe `assets` und `COPY --from=assets …` im Dockerfile prüfen |
| Seite ohne CSS/JS (dev) | `make fe-watch` bzw. `make fe-build` noch nicht gelaufen |
| `SSH-Key konnte nicht gelesen werden` | Volume-Pfad des Keys oder `SSH_PATH` falsch |
| Scheduler-Zeiten mit `+0000` | `timezone.ini` fehlt im Image |
| `Port is already allocated` | Port 8000, 8080 oder 3307 belegt (z. B. noch ein `php -S` aktiv), prüfen mit `netstat -ano \| findstr :8000` |
| `Unknown component "DataTable"` (nur im Container) | Groß-/Kleinschreibung: Ordner muss `templates/components` heißen. Umbenennen in zwei Schritten: `git mv templates/Components templates/components-tmp`, dann `git mv templates/components-tmp templates/components` |
| `db-pull-live`: `Access denied; you need … PROCESS privilege` | `--no-tablespaces` fehlt |
| `db-pull-live`: `Access denied for user 'michael'@'…'` | Passwort falsch, oder `michael` darf sich von dieser IP nicht anmelden (`SELECT user, host FROM mysql.user;` auf LXC 104) |
| `docker compose up`: `bind source path does not exist: …/ssh_key` | gewollt (`create_host_path: false`): `ssh_key` fehlt in `/opt/phpbackend`, Schlüssel dort erzeugen (B3 Schritt 2) |
| Worker: `file_get_contents(): … Is a directory` / `Unable to read key` | `./ssh_key` existierte beim Erstellen des Containers nicht (z. B. Schlüssel in `~/.ssh` statt in `/opt/phpbackend` angelegt), Docker hat dafür einen **leeren Ordner** angelegt. `docker compose down`, `rm -r ssh_key`, Schlüssel in `/opt/phpbackend` erzeugen/hinkopieren, `chmod 600 ssh_key`, `docker compose up -d` |
| `worker` ist `unhealthy`, `app` `healthy` | Der Worker erbt den Healthcheck des FrankenPHP-Images, der den Webserver prüft, den der Worker nicht startet. Beim Worker `healthcheck: disable: true` setzen (ist in beiden Compose-Dateien drin). Ob er arbeitet: `docker compose logs worker` |
| Host: `pull access denied` / `unauthorized` bei `docker compose pull` | nicht bei ghcr.io angemeldet oder Token abgelaufen: `docker login ghcr.io -u miro1310` |
| Host: `env file .env.prod.local not found` | Datei fehlt neben `compose.yaml` in `/opt/phpbackend` |
| Host: Geräte-Sync scheitert mit Login-Fehler | `ssh_key.pub` fehlt in der `authorized_keys` des Geräte-Benutzers, Test aus B3 Schritt 2 |
| Host: Seite unter `:8090` zeigt Fehler 500 | `docker compose logs app` bzw. `docker compose exec app tail -n 50 var/log/prod.log`, oft `DATABASE_URL` in `.env.prod.local` (Passwort mit Sonderzeichen URL-kodieren) |
| SSH zum Host fragt nach Passwort, obwohl der Schlüssel eingetragen ist | Verbindung kommt von einem anderen Rechner (Prompt prüfen!) oder Rechte/Besitzer von `~/.ssh` (700) und `authorized_keys` (600) falsch |
| `manifest unknown` bei `frankenphp:1-php8.5` | Tag gibt es nicht mehr/noch nicht, auf Docker Hub einen passenden wählen |
