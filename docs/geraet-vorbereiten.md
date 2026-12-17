<!-- Diese Datei wird auch im Frontend angezeigt (Gerät hinzufügen / bearbeiten). Einzige Stelle für diese Befehle. -->

Homebase verbindet sich per SSH mit dem Gerät. Damit Werte gelesen und Updates installiert werden können, muss das
Gerät (Debian/Ubuntu) einmalig eingerichtet werden. Alle Befehle als **root** auf dem Gerät ausführen, außer es steht
etwas anderes dabei.

Zuerst root werden. Das `-` ist wichtig, sonst werden Befehle wie `adduser` und `visudo` nicht gefunden:

```bash
su -
```

## 1. Benutzer anlegen

Nur für Homebase und ohne Passwort. Nicht `root` verwenden.

```bash
apt install -y sudo adduser
```

```bash
adduser --disabled-password --gecos "" phpbackend
```

Erst weitermachen, wenn das ohne Fehler durchgelaufen ist.

## 2. SSH-Schlüssel hinterlegen

Den öffentlichen Schlüssel **auf dem Docker-LXC** anzeigen und kopieren:

```bash
cat /opt/phpbackend/ssh_key.pub
```

Auf dem Gerät die Datei öffnen und die Zeile einfügen:

```bash
mkdir -p /home/phpbackend/.ssh
nano /home/phpbackend/.ssh/authorized_keys
```

Danach Besitzer und Rechte setzen, sonst ignoriert SSH den Schlüssel:

```bash
chown phpbackend:phpbackend /home/phpbackend
chmod 755 /home/phpbackend
chown -R phpbackend:phpbackend /home/phpbackend/.ssh
chmod 700 /home/phpbackend/.ssh
chmod 600 /home/phpbackend/.ssh/authorized_keys
```

## 3. Updates ohne Passwort erlauben

Datei öffnen:

```bash
visudo -f /etc/sudoers.d/phpbackend
```

Genau diese drei Zeilen einfügen, ohne sie umzubrechen:

```
Defaults:phpbackend env_keep += "DEBIAN_FRONTEND"
phpbackend ALL=(root) NOPASSWD: /usr/bin/apt-get -o DPkg\:\:Lock\:\:Timeout\=60 update -qq
phpbackend ALL=(root) NOPASSWD: /usr/bin/apt-get -o DPkg\:\:Lock\:\:Timeout\=60 -y -o Dpkg\:\:Options\:\:\=--force-confdef -o Dpkg\:\:Options\:\:\=--force-confold upgrade
```

## 4. Testen

Weiterhin auf dem Gerät. Erwartet: `EXIT=0` ohne Passwortabfrage.

```bash
su - phpbackend -c 'timeout 120 sudo -n apt-get -o DPkg::Lock::Timeout=60 update -qq; echo EXIT=$?'
```

## 5. Gerät in Homebase eintragen

IP-Adresse als Host, Port `22`, Benutzername `phpbackend`. Vor dem Speichern die Verbindung testen.
