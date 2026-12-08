# Tests

Alle Tests ausführen:

```
php bin/phpunit
```

Einzelne Testdatei ausführen:

```
php bin/phpunit tests/Device/Service/DeviceServiceTest.php
```

Einzelnen Test ausführen:

```
php bin/phpunit --filter test_unknown_device_returns_false
```

## Test-Datenbank (für Kernel-/Web-Tests)

Tests, die über den Container echte Services oder Requests nutzen, laufen gegen eine eigene Datenbank
`phpbackend_test` (Suffix `_test` aus `config/packages/doctrine.yaml`, `when@test`).

**Alle Befehle im Container ausführen** (`docker compose exec app ...` bzw. `make test`), nicht auf dem Host:
In der Test-Umgebung lädt Symfony absichtlich keine `.env.local`. Auf dem Host greift dann die Standard-`DATABASE_URL`
aus `.env` (PostgreSQL, `app_test`) → „could not find driver“. Im Container setzt `compose.yaml` die `DATABASE_URL` als
echte Umgebungsvariable, die auch für `--env=test` gilt.

### Einrichten

**Normalfall: nichts tun.** `make test` ruft vorher `make test-db` auf (`database:create --if-not-exists` +
`migrations:migrate --allow-no-migration`). Das `GRANT` steht in `docker/mysql/init/01-test-db-grant.sql` und läuft
automatisch, wenn der MySQL-Container mit leerem Volume startet. Die Schritte unten braucht es nur noch von Hand, wenn
das Volume schon vor dieser Datei existierte (Init-Skripte laufen dann nicht) oder ohne `make` gearbeitet wird.

1. Rechte für den DB-Benutzer `app` (der MySQL-Container gibt ihm nur Rechte auf `phpbackend`, sonst
   „Access denied for user 'app'@'%' to database 'phpbackend_test'“):

   ```powershell
   docker compose exec database mysql -uroot -proot -e "GRANT ALL PRIVILEGES ON ``phpbackend\_test%``.* TO 'app'@'%';"
   ```

   - `%` deckt auch Suffixe wie `phpbackend_test1` ab (ParaTest, `TEST_TOKEN`)
   - doppelte Backticks = Escaping in PowerShell; `\_` = echter Unterstrich (sonst Platzhalter für ein Zeichen)

2. Datenbank anlegen und migrieren:

   ```powershell
   docker compose exec app php bin/console doctrine:database:create --env=test
   docker compose exec app php bin/console doctrine:migrations:migrate --env=test -n
   ```

### Was wann nötig ist

| Was | Wann |
|---|---|
| `GRANT` | automatisch bei leerem Volume (Init-Skript); bei altem Volume einmal von Hand |
| `database:create --env=test` | automatisch bei `make test` |
| `migrations:migrate --env=test` | automatisch bei `make test`; ohne `make` nach jeder **neuen Migration** |
| `phpunit` | jedes Mal |

### Testdaten zurückrollen (dama/doctrine-test-bundle)

Ohne Hilfe bleibt alles, was ein Test anlegt, in `phpbackend_test` liegen. Das Bundle packt jeden Test in eine
Transaktion und rollt sie danach zurück.

1. Installieren:

   ```powershell
   docker compose exec app composer require --dev dama/doctrine-test-bundle
   ```

   Das Flex-Rezept trägt das Bundle in `config/bundles.php` (nur `test`) ein und legt
   `config/packages/test/dama_doctrine_test_bundle.yaml` an – prüfen, ob beides da ist.

2. PHPUnit-Extension in `phpunit.dist.xml` eintragen (nach `</testsuites>`). Ohne sie passiert nichts:

   ```xml
   <extensions>
       <bootstrap class="DAMA\DoctrineTestBundle\PHPUnit\PHPUnitExtension"/>
   </extensions>
   ```

3. Alte Testdaten einmalig entfernen (der `GRANT` bleibt erhalten, er hängt am Namen):

   ```powershell
   docker compose exec app php bin/console doctrine:database:drop --env=test --force
   docker compose exec app php bin/console doctrine:database:create --env=test
   docker compose exec app php bin/console doctrine:migrations:migrate --env=test -n
   ```

- Test: `make test` zweimal laufen lassen, dann
  `docker compose exec database mysql -uapp -papp -e "SELECT COUNT(*) FROM phpbackend_test.device;"` → **0**
- PHPUnit läuft hier in Version 13: Composer muss eine passende Bundle-Version finden.
- Beim Debuggen steht durch das Zurückrollen nichts in der DB → Daten im Test mit `dump()` ausgeben.

### Services im Test holen

- `static::getContainer()->get(...)` erst **nach** `createClient()` bzw. `bootKernel()` aufrufen.
- EntityManager über `EntityManagerInterface::class` holen. Unter `EntityManager::class` gibt es keinen Service
  („non-existent service Doctrine\ORM\EntityManager“).

## Hinweise

- **`createStub` statt `createMock`**, solange keine Aufruf-Erwartungen geprüft werden. PHPUnit 13 meldet bei Mocks ohne
  Erwartungen einen Notice, und `phpunit.dist.xml` hat `failOnNotice="true"`. `createMock` nur zusammen mit
  `expects(...)`, z. B. `expects($this->never())->method('flush')`.
- Damit die IDE `->method()` kennt, die Properties als Schnittmengentyp deklarieren: `private SshConnection&Stub $ssh;`
- Reihenfolge im Test: **vorbereiten** (Stubs konfigurieren) → **ausführen** → **prüfen**. Stubs, die erst nach dem
  Aufruf konfiguriert werden, wirken nicht.
- Unterschiedliches Verhalten je nach Argument: `willReturnCallback(fn (string $host) => ...)`.
- **`BufferedOutput::fetch()` leert den Puffer.** Einmal in eine Variable lesen und dann mehrfach prüfen.
- Kein `dd()` in Tests: beendet den Prozess („Premature end of PHP process“). Stattdessen `dump()`.
- Unvollständige Tests mit `static::markTestIncomplete('TODO');` markieren – sie erscheinen dann als „Incomplete“
  statt grün.
