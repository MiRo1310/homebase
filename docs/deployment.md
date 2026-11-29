# Deployment (Docker)

Wie das Backend in Docker läuft: lokal in **Docker Desktop** (mit eigener Datenbank zum Testen) und live auf dem
**Docker-Host im Homelab**. Wird Schritt für Schritt ergänzt (TODO Phase 2).

## Überblick

```
Lokal (Docker Desktop)                     Live (Docker-Host auf Proxmox, 192.168.1.8)
compose.yaml                               compose.prod.yaml
 ├─ app       (FrankenPHP)                  ├─ app
 ├─ worker    (nur bei Bedarf)              ├─ worker
 └─ database  (MySQL 8.0, Testdaten)        └─ Datenbank extern: LXC 104 (MySQL 8.0.41)
```

Beide nutzen **dasselbe Dockerfile**. Live kommt das Image fertig gebaut aus GitHub (`ghcr.io`), lokal wird es auf dem
eigenen Rechner gebaut.

| Teil | Wo |
|---|---|
| Webserver + PHP | Container `app` (FrankenPHP = PHP und Webserver in einem) |
| Scheduler-Worker | Container `worker`, gleiches Image, anderer Befehl |
| Datenbank lokal | Container `database` (MySQL 8.0) |
| Datenbank live | LXC 104, MySQL 8.0.41 (Ubuntu 24.04) |
| SSH-Key für die Geräte | Datei auf dem Rechner/Host, als Volume im Container |

---

## Teil A: Lokal in Docker Desktop

Ziel: Das Projekt läuft wie auf dem Server, ohne `php -S`, `npm run watch` usw. von Hand zu starten, und mit einer
**eigenen lokalen Datenbank**. Migrationen und Tests können so nichts an den Live-Daten auf LXC 104 kaputtmachen.

Voraussetzung: Docker Desktop ist installiert und läuft (`docker version` zeigt Client **und** Server).

### A1. `.dockerignore`

Legt fest, was **nicht** ins Image kopiert wird. Ohne die Datei landen `vendor/`, `node_modules/` und vor allem
`.env.local` (mit Passwörtern) im Image.

Datei `.dockerignore` im Projektordner:

```
.git
.idea
.env.local
.env.*.local
var/
vendor/
node_modules/
public/build/
public/bundles/
public/assets/
.phpunit.cache/
tests/
docs/
*.md
```

### A2. `Dockerfile`

Das Image wird in zwei Stufen gebaut:

1. **Stufe `assets`** (Node): baut CSS/JS mit Webpack Encore nach `public/build/`. Node wird nur dafür gebraucht und
   landet nicht im fertigen Image.
2. **Stufe `app`** (FrankenPHP): PHP-Erweiterungen, Composer-Abhängigkeiten ohne Dev-Pakete, Code, gebaute Assets.

Datei `Dockerfile` im Projektordner:

```dockerfile
# ---------- Stufe 1: Assets bauen ----------
FROM node:22-alpine AS assets
WORKDIR /app

# erst nur die Paketdateien kopieren -> Docker kann diese Schicht wiederverwenden,
# solange sich package.json/yarn.lock nicht ändern
COPY package.json yarn.lock ./
RUN corepack enable && yarn install --frozen-lockfile

# Quellen für den Build
COPY webpack.config.js postcss.config.js tsconfig.json ./
COPY assets/ assets/
COPY templates/ templates/
RUN yarn build

# ---------- Stufe 2: PHP-App ----------
FROM dunglas/frankenphp:1-php8.5 AS app
WORKDIR /app

# PHP-Erweiterungen (install-php-extensions ist im FrankenPHP-Image enthalten)
RUN install-php-extensions pdo_mysql intl opcache zip gmp

# Zeitzone für PHP (der Scheduler rechnet sonst in UTC)
RUN echo "date.timezone=Europe/Berlin" > /usr/local/etc/php/conf.d/timezone.ini

# Produktions-Einstellungen für PHP
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV APP_ENV=prod
# Caddy (Webserver in FrankenPHP) nur auf Port 80, ohne automatisches HTTPS
ENV SERVER_NAME=:80

COPY . .
COPY --from=assets /app/public/build public/build

RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && composer dump-env prod \
    && php bin/console cache:clear \
    && chown -R www-data:www-data var
```

Erklärung der wichtigsten Zeilen:

| Zeile | Warum |
|---|---|
| `node:22-alpine` | Webpack Encore 7 und Babel 8 brauchen ein aktuelles Node |
| `yarn install --frozen-lockfile` | installiert genau die Versionen aus `yarn.lock` |
| `dunglas/frankenphp:1-php8.5` | gleiche PHP-Version wie lokal (8.5). Gibt es den Tag nicht, auf Docker Hub bei `dunglas/frankenphp` nachsehen |
| `pdo_mysql` | Datenbank |
| `intl`, `zip`, `opcache` | übliche Symfony-Erweiterungen, `opcache` macht PHP deutlich schneller |
| `gmp` | phpseclib (SSH) rechnet damit viel schneller als ohne |
| `date.timezone=Europe/Berlin` | PHP ignoriert die Variable `TZ`, die Zeitzone muss in die `php.ini` |
| `composer install --no-dev` | ohne Dev-Pakete (Maker, Profiler, PHPUnit …) |
| `composer dump-env prod` | schreibt die Werte aus `.env` in `.env.local.php`, schneller beim Start. Variablen aus Compose haben trotzdem Vorrang |
| `chown … var` | Symfony muss in `var/` (Cache, Logs) schreiben können |

Hinweis: Durch `COPY . .` vor `composer install` wird bei jeder Code-Änderung auch Composer neu ausgeführt. Für den
Anfang ist das in Ordnung, optimieren kann man später.

**Test:**

```bash
docker build -t phpbackend .
```

Läuft ohne Fehler durch. Danach zeigt `docker images` ein Image `phpbackend`.

### A3. MySQL-Version abgleichen

Lokal dieselbe Hauptversion wie live, sonst können sich Migrationen unterschiedlich verhalten.

- Live (LXC 104): `SELECT VERSION();` → `8.0.41-0ubuntu0.24.04.1`
- Lokal deshalb Image `mysql:8.0`
- In `DATABASE_URL` immer `serverVersion=8.0.41` (auch in `.env.local` anpassen, dort steht noch `8.0.32`)

### A4. `compose.yaml` (lokal)

Die vorhandene `compose.yaml` stammt aus dem Symfony-Rezept (Postgres, Mailpit) und wird **ersetzt**.
`compose.override.yaml` (ebenfalls aus dem Rezept) löschen, sonst mischt Docker sie automatisch mit hinein.

Datei `compose.yaml`:

```yaml
# Gemeinsame Einstellungen für alle Dienste aus unserem Image (YAML-Anker, siehe unten)
x-app: &app-common
  build: .
  image: phpbackend
  environment:
    APP_ENV: prod
    APP_SECRET: lokal-nur-zum-testen-irgendein-langer-zufallswert
    DATABASE_URL: mysql://app:app@database:3306/phpbackend?serverVersion=8.0.41&charset=utf8mb4
    MESSENGER_TRANSPORT_DSN: doctrine://default?auto_setup=0
    SSH_PATH: /run/secrets/ssh_key
  volumes:
    - C:/Users/Micha/.ssh/id_ed25519:/run/secrets/ssh_key:ro

services:
  # läuft einmal, migriert die DB und beendet sich
  migrate:
    <<: *app-common
    command: php bin/console doctrine:migrations:migrate --no-interaction
    depends_on:
      database:
        condition: service_healthy

  app:
    <<: *app-common
    ports:
      - "8080:80"
    depends_on:
      migrate:
        condition: service_completed_successfully

  worker:
    <<: *app-common
    command: php bin/console messenger:consume scheduler_default --time-limit=3600 --memory-limit=128M -vv
    restart: unless-stopped
    profiles: [worker]
    depends_on:
      migrate:
        condition: service_completed_successfully

  database:
    image: mysql:8.0
    environment:
      MYSQL_DATABASE: phpbackend
      MYSQL_USER: app
      MYSQL_PASSWORD: app
      MYSQL_ROOT_PASSWORD: root
    ports:
      - "3307:3306"
    volumes:
      - database_data:/var/lib/mysql
    healthcheck:
      test: ["CMD", "mysqladmin", "ping", "-h", "localhost", "-uroot", "-proot"]
      interval: 5s
      timeout: 5s
      retries: 20

volumes:
  database_data:
```

Erklärung:

| Teil | Warum |
|---|---|
| `ports: "8080:80"` | im Browser `http://localhost:8080` |
| `database:3306` in `DATABASE_URL` | Container erreichen sich über den **Dienstnamen**, nicht über `localhost` |
| `"3307:3306"` bei `database` | von außen (PhpStorm, HeidiSQL) auf Port **3307** erreichbar, damit es nicht mit einem lokal installierten MySQL auf 3306 kollidiert |
| `volumes: database_data` | die Daten bleiben erhalten, auch wenn der Container neu erstellt wird |
| `x-app: &app-common` | Block mit allem, was `migrate`, `app` und `worker` gemeinsam haben. `x-…` ignoriert Compose als Dienst, `&app-common` gibt dem Block einen Namen (Anker) |
| `<<: *app-common` | fügt den benannten Block in den Dienst ein. Was im Dienst selbst steht (`command`, `ports` …), kommt dazu bzw. überschreibt |
| `image: phpbackend` | das gebaute Image bekommt einen Namen, so wird es nur **einmal** gebaut und von allen drei Diensten genutzt |
| `migrate` | läuft einmal `doctrine:migrations:migrate` und beendet sich. Nicht in `app` oder `worker` eingebaut, damit die Migration nie doppelt gleichzeitig läuft |
| `condition: service_completed_successfully` | `app` und `worker` starten erst, wenn `migrate` **erfolgreich** fertig ist. Schlägt die Migration fehl, startet die App gar nicht (statt mit kaputter DB zu laufen) |
| `healthcheck` + `condition: service_healthy` | `migrate` startet erst, wenn MySQL wirklich bereit ist |
| SSH-Key `:ro` | nur lesend eingebunden, `SSH_PATH` zeigt auf den Pfad **im** Container |
| `profiles: [worker]` | der Worker startet **nicht** automatisch, siehe unten |

**Warum der Worker ein Profil hat:** Er verbindet sich mit denselben **echten Geräten** wie der Live-Worker. Laufen
beide dauerhaft, holen sie doppelt Werte, und um 23:00 laufen zwei `apt-get update` gleichzeitig auf jedem Gerät
(APT-Lock). Deshalb lokal nur bei Bedarf starten (oder in der lokalen DB nur ein Testgerät eintragen).

### Zugangsdaten der lokalen Datenbank

Nur für lokal, Werte aus `compose.yaml`:

| | von deinem Rechner (PhpStorm, HeidiSQL …) | aus den anderen Containern |
|---|---|---|
| Host | `localhost` | `database` |
| Port | **`3307`** | `3306` |
| Datenbank | `phpbackend` | `phpbackend` |
| Benutzer / Passwort | `app` / `app` | `app` / `app` |
| root-Passwort | `root` | `root` |

Ohne Datenbank-Tool direkt im Container:

```bash
docker compose exec database mysql -uapp -papp phpbackend
```

### A5. Starten

```bash
docker compose up -d --build
```

- `--build`: Image neu bauen (nach Code-Änderungen nötig)
- `-d`: im Hintergrund

Worker zusätzlich starten:

```bash
docker compose --profile worker up -d --build
```

Status und Logs:

```bash
docker compose ps
docker compose logs -f app
docker compose logs -f worker
```

### A6. Datenbank einrichten

Die lokale DB ist anfangs **leer**. Die Tabellen legt der Dienst `migrate` bei jedem `docker compose up` automatisch an
bzw. bringt sie auf den neuesten Stand. Ob das geklappt hat:

```bash
docker compose logs migrate
```

Am Ende steht `[OK] Successfully migrated …` oder `Already at the latest version`.

**Warum die Migration nicht im Image steckt:** Beim Bauen gibt es keine Datenbank, und das Image soll lokal und live
gleich sein. Migrationen gehören deshalb zum Starten. Live laufen sie zunächst bewusst im Update-Skript (Teil B), damit
ein Fehler sofort auffällt und vorher ein Backup möglich ist.

Danach entweder **Testdaten von Hand** anlegen oder **die Live-Daten einmal kopieren**.

**Variante 1, Benutzer von Hand:**

```bash
docker compose exec app php bin/console security:hash-password
```

Den ausgegebenen Hash per SQL eintragen (z. B. in PhpStorm auf `localhost:3307`, Benutzer `app` / `app`). Spalten vorher
mit `DESCRIBE \`user\`;` prüfen, `user` ist in MySQL ein reserviertes Wort, deshalb die Backticks:

```sql
INSERT INTO `user` (email, hashed_password, roles) VALUES ('ich@example.com', '<hash>', '["ROLE_USER"]');
```

Gerät eintragen siehe [Neues Gerät anbinden](geraet-anbinden.md#9-gerät-im-backend-anlegen).

**Variante 2, Live-Daten kopieren:**

```bash
# auf dem eigenen Rechner (mysqldump fragt nach dem Passwort)
mysqldump -h 192.168.1.215 -u michael -p phpBackend > live.sql
# in die lokale DB einspielen
docker compose exec -T database mysql -uapp -papp phpbackend < live.sql
```

`live.sql` enthält echte Daten und gehört **nicht** ins Repository. Achtung: Dann sind alle echten Geräte auch lokal
eingetragen, den lokalen Worker dann nur bewusst starten.

### A7. Testen

- `http://localhost:8080` zeigt die Login-Seite, Login funktioniert, das Dashboard zeigt die Geräte
- `docker compose exec app php bin/console debug:scheduler` zeigt die Zeiten in `Europe/Berlin` (z. B. `+0100`, nicht
  `+0000`)
- `docker compose exec app php bin/console app:device:sync-ressource "<Gerätename>"` erreicht das Gerät per SSH

### A8. Alltag

| Was | Befehl |
|---|---|
| nach Code-Änderungen neu bauen und starten | `docker compose up -d --build` |
| stoppen | `docker compose down` |
| stoppen **und lokale DB löschen** | `docker compose down -v` |
| Symfony-Befehl im Container | `docker compose exec app php bin/console <befehl>` |
| Shell im Container | `docker compose exec app sh` |

### A9. Entwickeln mit der lokalen DB (Änderungen sofort sehen)

Im Container ist der Code **ins Image kopiert**. Änderungen sieht man dort erst nach `docker compose up -d --build`. Das
ist gewollt (Test wie live), zum Entwickeln aber zu umständlich. Deshalb zwei Wege:

| Wofür | Wie | URL |
|---|---|---|
| **Entwickeln** | PHP Built-in Server + `npm run watch` auf dem eigenen Rechner, DB im Container | `http://localhost:8000` |
| **Testen wie live** (vor dem Pushen) | `docker compose up -d --build` | `http://localhost:8080` |

Verschiedene Ports, damit beide gleichzeitig laufen können. Lauschen zwei Programme auf demselben Port, antwortet
zufällig eines davon (prüfen mit `netstat -ano | findstr :8080`).

**`.env.local` auf die lokale DB umstellen** (wird nur beim Start des Servers gelesen, danach neu starten):

```
DATABASE_URL="mysql://app:app@127.0.0.1:3307/phpbackend?serverVersion=8.0.41&charset=utf8mb4"
# Live-DB auf LXC 104, nur bei Bedarf:
# DATABASE_URL="mysql://michael:<passwort>@192.168.1.215:3306/phpBackend?serverVersion=8.0.41&charset=utf8mb4"
```

Damit können Migrationen und Tests beim Entwickeln nichts an den Live-Daten kaputtmachen.

**Alles mit einem Klick starten (PhpStorm, einmalig einrichten):**

1. **„DB“**: Run → Edit Configurations → `+` → Docker → **Docker Compose**, Compose file `./compose.yaml`, bei Services
   nur `database`
2. **„Assets“**: `+` → **npm**, Command `run`, Script `watch`
3. **„Server“**: `+` → **PHP Built-in Web Server**, Host `localhost`, Port **`8000`**, Document root `public`. Unten bei
   **Before launch** → `+` → *Run Another Configuration* → „DB“
4. **„Dev“**: `+` → **Compound**, darin „Server“ und „Assets“

Oben „Dev“ wählen und ▶: Zuerst startet die DB, dann laufen Server und Watcher parallel.

Warum der Watcher nicht unter *Before launch* steht: PhpStorm wartet, bis jeder *Before launch*-Schritt **fertig** ist.
`npm run watch` endet nie, die App würde nie starten. `docker compose` (DB) kehrt dagegen nach dem Start zurück.

Voraussetzung: PhpStorm kennt Docker (Settings → Build, Execution, Deployment → Docker → `+` → *Docker for Windows*).

- Test: Tailwind-Klasse ändern, Seite neu laden → Änderung ist ohne Neustart sichtbar
- Test: Unter `http://localhost:8000` erscheinen die Daten der lokalen DB (dieselben wie in PhpStorm auf
  `localhost:3307`)

---

## Teil B: Live auf dem Docker-Host

### B1. Compose-Datei für den Server

_Folgt in TODO 2.3._

### B2. Image per GitHub Actions

_Folgt in TODO 2.4._

### B3. Docker-Host einrichten und ausrollen

_Folgt in TODO 2.5._ Gleicher Ablauf wie beim C#-Projekt, siehe Obsidian `Proxmox Container/Docker Proxmox.md`.

---

## Fehlersuche

| Problem | Ursache / Lösung |
|---|---|
| `docker build`: `manifest unknown` bei `frankenphp:1-php8.5` | Tag gibt es nicht, auf Docker Hub einen passenden Tag wählen |
| `app` startet, Seite zeigt Fehler 500 | Prod zeigt keine Details: `docker compose logs app` bzw. `docker compose exec app tail -n 50 var/log/prod.log`. Häufig: Tabellen fehlen (`Base table or view not found`), fehlende Env-Variable, DB nicht erreichbar |
| `app` startet gar nicht, `migrate` mit Fehler beendet | `docker compose logs migrate`, Migration reparieren, dann erneut `docker compose up -d` |
| `SQLSTATE[HY000] [2002] Connection refused` | in `DATABASE_URL` steht `localhost` statt `database`, oder MySQL ist noch nicht bereit |
| Seite ohne CSS/JS | Assets fehlen im Image: Stufe `assets` und `COPY --from=assets …` prüfen |
| `SSH-Key konnte nicht gelesen werden` | Volume-Pfad des Keys oder `SSH_PATH` falsch |
| Scheduler-Zeiten mit `+0000` | `timezone.ini` fehlt im Image |
| `Port is already allocated` | Port 8080 oder 3307 ist belegt, in `compose.yaml` einen anderen nehmen |
| `Unknown component "DataTable"` (nur im Container) | Groß-/Kleinschreibung: Ordner heißt `templates/Components`, erwartet wird `templates/components`. Windows ignoriert das, Linux nicht. Umbenennen in zwei Schritten: `git mv templates/Components templates/components-tmp`, dann `git mv templates/components-tmp templates/components` |
| Lokaler Server spricht mit der Live-DB | `DATABASE_URL` in `.env.local` zeigt noch auf `192.168.1.215`, auf `127.0.0.1:3307` umstellen (A9) |
