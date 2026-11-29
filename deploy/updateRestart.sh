#!/bin/bash
# Update auf dem Docker-Host: neues Image holen, Container neu starten, Migrationen ausführen.
#
# Liegt auf dem Host in /opt/phpbackend (neben compose.yaml, .env.prod.local und ssh_key).
# Aufruf: bash /opt/phpbackend/updateRestart.sh
# Doku:   docs/deployment.md, Abschnitt B3
#
# Voraussetzung: einmalig "docker login ghcr.io -u miro1310" (Token nur mit read:packages, steht im Passwort-Manager).

set -euo pipefail
cd "$(dirname "$0")"

echo "[INFO] Neues Image holen ..."
docker compose pull

echo "[INFO] Container neu starten ..."
docker compose up -d --wait app
docker compose up -d worker

echo "[INFO] Migrationen ausführen ..."
docker compose exec -T app php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

echo "[INFO] Alte, nicht mehr verwendete Images aufräumen ..."
docker image prune -f

echo "[INFO] Fertig. Status:"
docker compose ps
