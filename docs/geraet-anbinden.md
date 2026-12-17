# Neues Gerät anbinden

Checkliste, um ein Gerät (LXC-Container, VM, Raspberry Pi …) so einzurichten, dass das Backend per SSH

- Systemwerte und Updates **auslesen** kann (kein root nötig),
- die **Paketlisten aktualisieren** (`apt-get update`) und
- Updates **installieren** (`apt-get upgrade`) kann,
- nur auf dem Docker-Host: die **installierten Versionen** der Container lesen kann (Schritt 10).

Jedes Gerät wird damit **einmal** vollständig eingerichtet, auch wenn das Upgrade im Backend noch nicht gebaut ist.

**Die Befehle zum Abarbeiten stehen in [Gerät vorbereiten](geraet-vorbereiten.md)**, und nur dort. Dieselbe Datei zeigt
Homebase im Formular „Gerät hinzufügen“ an. Hier stehen die Erklärungen, Stolperfallen, Tests und die Fehlersuche dazu.

Erstmals durchgeführt auf LXC 104 (Ubuntu, APT 2.7.14) mit dem Benutzer `michael`.

**Angebundene Geräte:**

| Gerät (Name in `device`) | Host | SSH-Benutzer | sudoers-Datei |
|---|---|---|---|
| Php Backend MySQL (LXC 104) | 192.168.1.215 | `michael` | `/etc/sudoers.d/phpbackend` |
| Docker (Docker-LXC, auf dem das Backend selbst läuft) | 192.168.1.8 | `phpbackend` | `/etc/sudoers.d/phpbackend` |

## Überblick

```
PHP-Backend ──SSH (privater Schlüssel)──▶ Gerät
                                            ├─ ~/.ssh/authorized_keys   (öffentlicher Schlüssel)
                                            └─ /etc/sudoers.d/phpbackend (was ohne Passwort als root erlaubt ist)
```

Ob ein Befehl als root laufen darf, entscheidet **das Gerät** (sudoers), nicht das Backend. Die Einrichtung passiert also
komplett auf dem Gerät.

Im Folgenden steht `deviceuser` für den SSH-Benutzer und `<host>` für die IP des Geräts. In der Kurzanleitung heißt der
Benutzer `phpbackend`. Wird ein anderer verwendet (wie `michael` auf LXC 104), dort überall den Namen ersetzen.

---

## 1. Root-Zugang auf dem Gerät

Für die Einrichtung werden root-Rechte gebraucht. Entweder

- als Benutzer mit sudo-Rechten: Befehle mit `sudo` davor ausführen, oder
- bei einem Proxmox-Container direkt als root, auf dem **Proxmox-Host**:

  ```bash
  pct enter <container-id>
  ```

Ohne root kommt bei `visudo -f /etc/sudoers.d/…` die Meldung `Permission denied`.

**Solange an sudoers gearbeitet wird, eine root-Sitzung offen lassen.** Geht etwas schief, lässt es sich darüber
reparieren.

## 2. SSH-Benutzer festlegen

- [ ] Benutzer festlegen, mit dem sich das Backend verbindet. Er wird später beim Gerät in der Spalte `username`
  eingetragen (max. 20 Zeichen).

Empfehlung: ein **eigener Benutzer nur für das Backend** (z. B. `phpbackend`), ohne Mitgliedschaft in der Gruppe `sudo`.
Dann kann jemand mit dem privaten Schlüssel des Backends auch nur genau die freigegebenen Befehle ausführen.

Befehl: [Gerät vorbereiten, Schritt 1](geraet-vorbereiten.md#1-benutzer-anlegen).

Ein bestehender Benutzer mit allgemeinen sudo-Rechten (wie `michael` auf LXC 104) funktioniert auch. Er darf mit Passwort
dann zwar alles, das Backend kennt das Passwort aber nicht und kann deshalb nur die freigegebenen Befehle ausführen.

**Nicht `root` verwenden.** Dann hätte das Backend vollen Zugriff auf das Gerät.

## 3. Öffentlichen SSH-Schlüssel hinterlegen

Es gibt **zwei** Schlüssel, die sich anmelden müssen. Beide kommen als je **eine Zeile** in dieselbe
`authorized_keys` (eine Zeile pro Schlüssel, beide funktionieren unabhängig):

| Schlüssel | wofür | öffentlichen Teil holen |
|---|---|---|
| **Live** (Docker-LXC) | der Worker auf dem Server | auf dem Docker-LXC: `cat /opt/phpbackend/ssh_key.pub` |
| **Lokal** (eigener Rechner) | Entwickeln im Dev-Container (`make …`) | auf dem eigenen Rechner: `cat ~/.ssh/id_ed25519.pub` |

Der private Live-Schlüssel liegt im **Projektordner** `/opt/phpbackend/ssh_key`, nicht in `~/.ssh/`
(siehe [Deployment](deployment.md), B3 Schritt 2).

- [ ] Auf dem Gerät beim SSH-Benutzer eintragen, siehe
  [Gerät vorbereiten, Schritt 2](geraet-vorbereiten.md#2-ssh-schlüssel-hinterlegen). Dort wird nur der Live-Schlüssel
  hinterlegt, zum Entwickeln die lokale `.pub`-Zeile zusätzlich einfügen.

  SSH ignoriert `authorized_keys`, wenn die Rechte zu offen sind.

  Ist das Gerät der Docker-LXC selbst, geht es auch direkt dort (anhängen mit `>>`, ein `>` würde die Datei
  überschreiben):

  ```bash
  cat /opt/phpbackend/ssh_key.pub >> /home/deviceuser/.ssh/authorized_keys
  ```

- Test live (auf dem Docker-LXC): `ssh -i /opt/phpbackend/ssh_key deviceuser@<host> "echo ok"` gibt `ok` aus, ohne
  Passwortabfrage
- Test lokal (eigener Rechner): `ssh deviceuser@<host> "echo ok"`

## 4. Voraussetzungen prüfen

```bash
apt-get --version | head -1    # ≥ 1.9.11, sonst wirkt DPkg::Lock::Timeout nicht (wird still ignoriert)
command -v sudo                # fehlt in LXC-Templates oft → apt install sudo
command -v apt-get             # Pfad, meist /usr/bin/apt-get
command -v timeout             # meist /usr/bin/timeout (coreutils)
```

| System | APT | `DPkg::Lock::Timeout` |
|---|---|---|
| Debian 10 | 1.8 | ❌ |
| Debian 11 / 12 | 2.2 / 2.6 | ✅ |
| Ubuntu 18.04 | 1.6 | ❌ |
| Ubuntu 20.04+ | 2.0+ | ✅ |

Weicht der Pfad von `apt-get` ab, muss er in der sudoers-Datei angepasst werden.

## 5. sudoers-Datei anlegen

Befehl und Inhalt der Datei (genau **drei Zeilen**, keine Zeile umbrechen):
[Gerät vorbereiten, Schritt 3](geraet-vorbereiten.md#3-updates-ohne-passwort-erlauben).

Speichern in `nano`: `Strg+O`, `Enter`, `Strg+X`. `visudo` prüft die Syntax beim Speichern. Bei einem Fehler fragt es
„What now?“: `e` = zurück in den Editor, `x` = Änderungen verwerfen.

### Was die Zeilen bedeuten

| Zeile | Zweck |
|---|---|
| `Defaults:… env_keep += "DEBIAN_FRONTEND"` | `sudo` entfernt sonst fast alle Umgebungsvariablen. `DEBIAN_FRONTEND=noninteractive` muss durchkommen, damit Pakete beim Upgrade nie nachfragen (ohne Terminal würde der Prozess hängen). |
| `… update -qq` | Paketlisten aktualisieren. `DPkg::Lock::Timeout=60` wartet bis zu 60 s auf den APT-Lock, statt sofort abzubrechen. |
| `… -y … --force-confdef … --force-confold upgrade` | Updates installieren, ohne Rückfrage. Eigene Änderungen an Konfigurationsdateien bleiben erhalten. `upgrade` installiert keine neuen Pakete und entfernt nichts. |

Aufbau einer Regel: `wer ALL=(als wer) NOPASSWD: genauer Befehl`.

### Stolperfallen

- **`:` und `=` in den Argumenten mit `\` maskieren.** Nur in der sudoers-Datei. Im echten Befehl stehen keine
  Backslashes.
- **Kein Punkt und keine Tilde im Dateinamen.** Dateien wie `phpbackend.conf` in `/etc/sudoers.d/` werden
  **stillschweigend ignoriert**.
- **Keine Platzhalter** wie `/usr/bin/apt-get *`. Damit wäre auch `apt-get install` erlaubt, und über ein präpariertes
  Paket wird man root.
- **Der Befehl muss Zeichen für Zeichen passen.** Andere Reihenfolge der Argumente, fehlendes `-qq` usw. → `sudo` fragt
  nach einem Passwort (und bricht mit `-n` ab).
- `timeout` steht **nicht** in der Regel. Es läuft vor `sudo` als normaler Benutzer, `sudo` leitet das Signal an
  `apt-get` weiter.

### Bewusst nicht in sudoers

`apt full-upgrade` und `apt autoremove` können Pakete **entfernen** und werden deshalb **von Hand** auf dem Gerät
ausgeführt (mit `sudo` und Passwort, ohne eigene Regel). Das Backend zeigt nur an, wann das sinnvoll ist (TODO 3.6).

## 6. sudoers prüfen

```bash
sudo visudo -cf /etc/sudoers.d/phpbackend    # → "parsed OK"
ls -l /etc/sudoers.d/phpbackend              # → -r--r----- 1 root root
```

Falsche Rechte: `sudo chmod 0440 /etc/sudoers.d/phpbackend`.

## 7. Als SSH-Benutzer testen

Ist der Benutzer in der Gruppe `sudo`, vorher den Passwort-Cache leeren. Sonst laufen die Tests auch ohne die neue Regel
durch.

```bash
sudo -k
sudo -n -l
```

- Test: `sudo -n -l` zeigt unten die beiden `NOPASSWD`-Regeln

```bash
timeout 120 sudo -n apt-get -o DPkg::Lock::Timeout=60 update -qq; echo $?
```

- Test: Ausgabe `0`, keine Passwortabfrage
- Test (Gegenprobe): `sudo -n apt-get install htop` wird abgelehnt (`a password is required`)

## 8. So testen, wie das Backend es aufruft

Vom Backend-Rechner aus, nicht interaktiv über SSH (genau wie phpseclib):

```bash
ssh -i <pfad-aus-SSH_PATH> deviceuser@<host> "timeout 120 sudo -n apt-get -o DPkg::Lock::Timeout=60 update -qq; echo EXIT=\$?"
```

- Test: `EXIT=0`, keine Passwortabfrage
- Test: auf dem Gerät zeigt `ls -l --time-style=long-iso /var/lib/apt/lists/ | head` aktuelle Zeitstempel

Optional das Upgrade einmal von Hand mit dem genauen Befehl auslösen (installiert wirklich Updates):

```bash
DEBIAN_FRONTEND=noninteractive timeout 3600 sudo -n apt-get -o DPkg::Lock::Timeout=60 -y -o Dpkg::Options::=--force-confdef -o Dpkg::Options::=--force-confold upgrade; echo $?
```

## 9. Gerät im Backend anlegen

Bis es die Geräteseite gibt (TODO 3.1), per SQL. `created_at`/`updated_at` setzt sonst Doctrine, hier also von Hand:

```sql
INSERT INTO device (name, host, port, username, created_at, updated_at)
VALUES ('Mein Gerät', '192.168.1.x', 22, 'deviceuser', NOW(), NOW());
```

- Test: `php bin/console app:device:sync-updates "Mein Gerät"` läuft ohne Fehler

## 10. Nur Docker-Host: Container-Versionen freigeben

Nur auf dem **Docker-LXC** (192.168.1.8). Das Backend liest darüber die **installierte Version** jeder Anwendung
(Homebase, C#-Backend …) für die Versionskarten auf dem Dashboard.

Die Version kommt aus dem Image-Label `org.opencontainers.image.version`. Das setzt `docker/metadata-action` im
Docker-Workflow automatisch (bei einem Release = Tag, z. B. `0.2.0`). Ein Image ohne dieses Label liefert eine
**leere** Version.

### Warum ein Skript statt `docker` direkt

- Der SSH-Benutzer kommt **nicht** in die Gruppe `docker`. Die ist praktisch root
  (`docker run -v /:/host … chroot /host` = Root-Shell auf dem Host).
- Den `docker ps --format …`-Befehl direkt in sudoers freizugeben ist fehleranfällig (`{{`, `"`, `'`, `\t` müssten
  exakt maskiert werden), und `docker *` würde wieder alles erlauben.
- Das Skript gehört root, hat keine Parameter und kann nur Namen und Versionen auflisten. Genau dieses eine Skript wird
  per sudoers erlaubt.

### Einrichten (als root)

```bash
cat > /usr/local/bin/container-versions <<'EOF'
#!/bin/sh
exec docker ps --format '{{.Names}}\t{{.Label "org.opencontainers.image.version"}}'
EOF
chown root:root /usr/local/bin/container-versions
chmod 755 /usr/local/bin/container-versions
```

**Das Skript muss root gehören und darf für den SSH-Benutzer nicht beschreibbar sein.** Sonst könnte er beliebige
Befehle hineinschreiben und per sudo als root ausführen.

In die sudoers-Datei des Geräts (`sudo visudo -f /etc/sudoers.d/phpbackend`) zusätzlich, `deviceuser` ersetzen:

```
deviceuser ALL=(root) NOPASSWD: /usr/local/bin/container-versions
```

### Testen

Vom Backend-Rechner aus, so wie das Backend es aufruft:

```bash
ssh -i <pfad-aus-SSH_PATH> deviceuser@192.168.1.8 "sudo -n /usr/local/bin/container-versions"
```

- Test: keine Passwortabfrage, eine Zeile pro **laufendem** Container: `Name<TAB>Version`
- Test (Gegenprobe): `sudo -n docker ps` wird abgelehnt (`a password is required`)

Beispielausgabe (13.12.2026):

```
phpbackend-worker-1	0.2.0
phpbackend-app-1	0.2.0
BackendServer	
mysql-db	
portainer	
```

Container ohne Label (hier `BackendServer`, `mysql-db`, `portainer`) haben eine leere Version. Damit das C#-Backend
(`BackendServer`) eine Version zeigt, muss sein Docker-Workflow die Labels von `docker/metadata-action` mit ins Image
geben (`labels: ${{ steps.meta.outputs.labels }}`) und der Container mit einem neuen Release-Image laufen. Ein
gestoppter Container taucht gar nicht auf (`docker ps` zeigt nur laufende).

---

## Die Befehle, die das Backend schickt

Die Befehle mit `sudo` müssen **genau** zu den Regeln in Schritt 5 passen. Im Code stehen alle an **einer** Stelle, als
Konstanten in `src/Device/Apt/AptCommand.php`. Ändert sich einer, müssen Code **und** sudoers-Regel auf allen Geräten
angepasst werden.

| Zweck | Konstante | Befehl |
|---|---|---|
| Paketlisten aktualisieren | `AptCommand::REFRESH_PACKAGE_LISTS` | `timeout 120 sudo -n apt-get -o DPkg::Lock::Timeout=60 update -qq` |
| Updates installieren | `AptCommand::UPGRADE` | `DEBIAN_FRONTEND=noninteractive timeout 3600 sudo -n apt-get -o DPkg::Lock::Timeout=60 -y -o Dpkg::Options::=--force-confdef -o Dpkg::Options::=--force-confold upgrade` |
| Updates auslesen (kein root) | `AptCommand::SIMULATE_UPGRADE` | `apt-get -s upgrade` |

Nur auf dem Docker-Host (Schritt 10), Konstante in `src/Release/DockerCommand.php`:

| Zweck | Konstante | Befehl |
|---|---|---|
| Installierte Versionen der Container | `DockerCommand::CONTAINER_VERSIONS` | `sudo -n /usr/local/bin/container-versions` |

Die Laufzeitgrenzen auf dem Gerät stehen als `AptCommand::REFRESH_PACKAGE_LISTS_TIMEOUT_SECONDS` und
`AptCommand::UPGRADE_TIMEOUT_SECONDS` daneben, damit das SSH-Timeout in PHP daraus abgeleitet werden kann.

- `-n`: ohne passende Regel sofort abbrechen, statt auf ein Passwort zu warten, das nie kommt.
- `timeout`: beendet den Prozess **auf dem Gerät**, damit ein hängendes `apt-get` den Lock nicht dauerhaft hält. Das
  SSH-Timeout in PHP muss etwas **länger** sein (sonst gibt PHP vor dem Gerät auf). Beim Upgrade großzügig: Ein Abbruch
  mitten in `dpkg` hinterlässt ein halb installiertes System (`sudo dpkg --configure -a` nötig).

## Fehlersuche

| Meldung | Ursache |
|---|---|
| `Permission denied` bei `visudo -f …` | nicht als root, `sudo` davor oder `pct enter` |
| `a password is required` / `not allowed to execute` | Regel passt nicht zum Befehl (Argumente, Reihenfolge, Pfad), falscher Benutzer in der Regel, oder die Datei wird ignoriert (Punkt im Namen) |
| `sudo: a terminal is required` / `you must have a tty` | `requiretty` ist gesetzt (bei Debian/Ubuntu standardmäßig nicht) |
| `Could not get lock /var/lib/apt/lists/lock` | ein anderer `apt`-Prozess läuft noch, siehe unten |
| `syntax error` beim Speichern | Zeile umgebrochen oder `:`/`=` nicht maskiert |
| SSH fragt nach Passwort / `Permission denied (publickey)` | `authorized_keys` fehlt, falscher Schlüssel oder zu offene Rechte auf `~/.ssh` **oder dem Home-Verzeichnis** (darf für Gruppe/andere nicht beschreibbar sein, prüfen mit `ls -ld /home/deviceuser`) |
| `adduser: command not found` als root | mit `su` oder `su root -` gewechselt, `/usr/sbin` fehlt im `PATH` → `su -` verwenden |
| Container-Version leer | Image hat kein Label `org.opencontainers.image.version` (Workflow ohne `labels`, oder altes Image) |
| Anwendung fehlt in der Versionsliste | Container läuft nicht, oder der Container-Name im Code passt nicht zu `docker ps` |

Wer den APT-Lock hält:

```bash
ps -eo pid,etime,cmd | grep -E '[a]pt|[d]pkg'
```

`etime` = Laufzeit. Ein `apt-get update`, das seit Stunden läuft, ist hängen geblieben. `apt.systemd.daily` oder
`unattended-upgrade` ist die automatische Aktualisierung des Geräts selbst und erledigt sich nach kurzer Zeit.
