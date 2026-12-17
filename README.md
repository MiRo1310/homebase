# Portfolio-Shop (Symfony/PHP)

Details zu Ziel und Architektur siehe [KONZEPT.md](KONZEPT.md), Aufgaben-Fortschritt siehe [TODO.md](TODO.md).

https://claude.ai/code/artifact/088bb3fd-438d-4cd9-9432-69c6112abc39

## Schnellstart

```
composer install
yarn install
php bin/console doctrine:migrations:migrate
php -S localhost:8000 -t public
```

Vorher `.env.local` mit der DB-Verbindung anlegen, siehe [Setup](docs/setup.md).

## Statische Analyse (PHPStan)

```
vendor/bin/phpstan analyse src --level 8
```

Läuft auch in GitHub Actions (Job `phpstan` in `.github/workflows/tests.yml`).

## Dokumentation

| Bereich | Inhalt |
|---|---|
| [Setup & lokal starten](docs/setup.md) | Installation, `.env.local`, Webserver, Routing |
| [Datenbank & Migrationen](docs/datenbank-migrationen.md) | Entities, Migrationen, Doctrine-Beziehungen, IDs, Fixtures |
| [Console-Commands](docs/console-commands.md) | eigene Commands (`app:device:sync-updates`), Commands auf Methoden |
| [Docker & Deployment](docs/deployment.md) | lokal entwickeln mit `make docker-up` (Dev-Container), Live-DB kopieren, Image für den Server, Update-Ablauf |
| [Gerät vorbereiten](docs/geraet-vorbereiten.md) | Kurzanleitung mit allen Befehlen, wird auch im Formular „Gerät hinzufügen“ angezeigt |
| [Neues Gerät anbinden](docs/geraet-anbinden.md) | SSH-Benutzer, Schlüssel, sudoers für `apt-get update`/`upgrade`, Tests, Fehlersuche |
| [Scheduler & Worker](docs/scheduler.md) | zeitgesteuerte Aufgaben, Worker starten, Cron-Syntax, Zeitzone |
| [Tests](docs/tests.md) | PHPUnit ausführen, Stubs/Mocks, Stolperfallen |
| [Frontend](docs/frontend.md) | Webpack Encore, Sass, Tailwind, Stimulus |
| [TypeScript](docs/typescript.md) | TypeScript-Einrichtung |
| [Sonstiges](docs/sonstiges.md) | Composer, Cache, Autowiring-Fehler |
