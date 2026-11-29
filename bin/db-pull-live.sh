#!/usr/bin/env bash
# Holt den aktuellen Stand der Live-DB (LXC 104) und überschreibt damit die lokale Docker-DB.
#
# Aufruf: make db-pull-live              (oder: bash bin/db-pull-live.sh)
#         make db-pull-live ARGS=-y      ohne Rückfrage (bash bin/db-pull-live.sh -y)
# Doku:   docs/deployment.md, Abschnitt A6
#
# - mysqldump läuft im lokalen Container "database" (kein MySQL-Client auf Windows nötig)
# - Das Live-Passwort kommt aus LIVE_DB_PASSWORD in .env.local, fehlt es dort, wird es abgefragt
# - Die lokale DB wird komplett ersetzt (auch die Migrations-Tabelle)
#
# Andere Quelle über Umgebungsvariablen, z. B.: LIVE_USER=readonly make db-pull-live

set -euo pipefail
export MSYS_NO_PATHCONV=1
cd "$(dirname "$0")/.."

LIVE_HOST="${LIVE_HOST:-192.168.1.215}"
LIVE_USER="${LIVE_USER:-michael}"
LIVE_DATABASE="${LIVE_DATABASE:-phpBackend}"
LOCAL_DATABASE="${LOCAL_DATABASE:-phpbackend}"

echo "Live:  ${LIVE_USER}@${LIVE_HOST}/${LIVE_DATABASE}"
echo "Lokal: Container 'database'/${LOCAL_DATABASE}"
echo ""
# -y als erstes Argument überspringt die Rückfrage (so ruft es make docker-init auf)
if [[ "${1:-}" != "-y" ]]; then
    read -r -p "Die lokale DB wird komplett mit dem Live-Stand überschrieben. Fortfahren? (j/n) " answer
    if [[ "$answer" != "j" ]]; then
        echo "Abgebrochen."
        exit 0
    fi
fi

LIVE_DB_PASSWORD="$(grep -E '^LIVE_DB_PASSWORD=' .env.local 2>/dev/null | cut -d= -f2- | tr -d '"\r' || true)"
if [[ -z "$LIVE_DB_PASSWORD" ]]; then
    read -r -s -p "Passwort für ${LIVE_USER}@${LIVE_HOST}: " LIVE_DB_PASSWORD
    echo ""
fi

MYSQL_PWD="$LIVE_DB_PASSWORD"
# wird mit "-e MYSQL_PWD" an den Container weitergegeben und dort von mysqldump gelesen
export MYSQL_PWD

echo "Starte lokale DB (falls noch nicht laufend) ..."
docker compose up -d --wait database

echo "Hole Dump von ${LIVE_HOST} und spiele ihn lokal ein ..."
# Das Skript für den Container geht per stdin an bash (Heredoc).
# pipefail: schlägt mysqldump fehl, gilt der ganze Aufruf als fehlgeschlagen.
docker compose exec -T -e MYSQL_PWD database bash -s <<EOF
set -euo pipefail
mysql -uroot -proot -e 'DROP DATABASE IF EXISTS \`${LOCAL_DATABASE}\`; CREATE DATABASE \`${LOCAL_DATABASE}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL ON \`${LOCAL_DATABASE}\`.* TO "app"@"%";'
mysqldump -h '${LIVE_HOST}' -u '${LIVE_USER}' --single-transaction --no-tablespaces '${LIVE_DATABASE}' | mysql -uroot -proot '${LOCAL_DATABASE}'
EOF

echo ""
echo "Fertig: lokale DB entspricht jetzt dem Live-Stand."
echo "Achtung: Alle echten Geräte sind jetzt auch lokal eingetragen. Den Worker nur bewusst starten (make worker-up)."
