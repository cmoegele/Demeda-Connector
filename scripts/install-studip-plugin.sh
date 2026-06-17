#!/usr/bin/env bash
# Demeda-Connector — Stud.IP-Plugin installieren (Symlink, DB, Aktivierung).
set -euo pipefail

REPO_ROOT="$(cd "$(dirname "$0")/.." && pwd)"
export STUDIP_PATH="${STUDIP_PATH:-/var/www/studip-test}"
export DB_STUDIP_HOST="${DB_STUDIP_HOST:-localhost}"
export DB_STUDIP_DATABASE="${DB_STUDIP_DATABASE:-studip}"
export DB_STUDIP_USER="${DB_STUDIP_USER:-studip}"

if [[ -z "${DB_STUDIP_PASSWORD:-}" ]]; then
    echo "FEHLER: DB_STUDIP_PASSWORD ist nicht gesetzt." >&2
    echo "Beispiel:" >&2
    echo "  export DB_STUDIP_PASSWORD='geheim'" >&2
    echo "  sudo -E bash scripts/install-studip-plugin.sh" >&2
    exit 1
fi

echo "=== Demeda-Connector — Stud.IP-Installation ==="
echo "Repository:  ${REPO_ROOT}"
echo "Stud.IP:     ${STUDIP_PATH}"
echo "Datenbank:   ${DB_STUDIP_DATABASE}@${DB_STUDIP_HOST}"
echo

exec bash "${REPO_ROOT}/cli/studip_deploy.sh"
