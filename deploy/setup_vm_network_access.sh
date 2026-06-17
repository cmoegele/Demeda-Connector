#!/usr/bin/env bash
# Auf der Ubuntu-VM (Stud.IP) ausführen: Apache für Netzwerkzugriff vorbereiten.
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
CONF_SRC="${SCRIPT_DIR}/studip-test-network.conf"
CONF_DST="/etc/apache2/sites-available/studip-test.conf"

if [[ "${EUID}" -ne 0 ]]; then
    echo "Bitte mit sudo ausführen."
    exit 1
fi

cp "${CONF_SRC}" "${CONF_DST}"
a2ensite studip-test.conf >/dev/null 2>&1 || true
apache2ctl configtest
systemctl reload apache2

echo "Apache neu geladen."
echo "Test lokal:  curl -I http://127.0.0.1/"
echo "Test im LAN: curl -I http://192.168.122.35/"
