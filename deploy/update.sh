#!/usr/bin/env bash
# Met à jour CommerceInfo avec la dernière version du dépôt GitHub (en root).
set -euo pipefail
APP_DIR="/opt/commerceinfo"
/usr/local/bin/commerceinfo-backup || true
git -C "$APP_DIR" config --global --add safe.directory "$APP_DIR" 2>/dev/null || true
git -C "$APP_DIR" pull --ff-only
cd "$APP_DIR" && npm ci --omit=dev
chown -R commerceinfo:commerceinfo "$APP_DIR"
systemctl restart commerceinfo
echo "Mise à jour terminée."
