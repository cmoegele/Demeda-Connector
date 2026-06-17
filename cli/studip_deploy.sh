#!/usr/bin/env bash
# Deployt Demeda-Connector (Stud.IP-Plugin Moses-Connector) nach STUDIP_PATH.
set -euo pipefail

PLUGIN_SRC="$(cd "$(dirname "$0")/.." && pwd)"
STUDIP="${STUDIP_PATH:-/var/www/studip-test}"
TARGET_DIR="$STUDIP/public/plugins_packages/UOL"
TARGET_LINK="$TARGET_DIR/MosesConnector"

echo "Plugin-Quelle: $PLUGIN_SRC"
echo "Stud.IP:       $STUDIP"

if [[ ! -d "$STUDIP/cli" ]]; then
    echo "Stud.IP-Installation nicht gefunden: $STUDIP" >&2
    exit 1
fi

run_as_www() {
    if id www-data &>/dev/null; then
        sudo -u www-data "$@"
    else
        "$@"
    fi
}

echo "→ Dateirechte für Apache (www-data) setzen …"
chmod -R o+rX "$PLUGIN_SRC"

echo "→ Verzeichnis und Symlink anlegen …"
sudo mkdir -p "$TARGET_DIR"
sudo ln -sfn "$PLUGIN_SRC" "$TARGET_LINK"
sudo chown -h www-data:www-data "$TARGET_LINK" 2>/dev/null || true

echo "→ Datenbank-Setup (Register, Migrationen, Phase 1) …"
php "$PLUGIN_SRC/cli/pdo_install.php"

echo "→ Plugin in Stud.IP registrieren …"
cd "$STUDIP"
run_as_www php cli/studip plugin:register "public/plugins_packages/UOL/MosesConnector" || true
run_as_www php cli/studip plugin:activate "Moses-Connector" || true
run_as_www php cli/studip plugin:migrate "Moses-Connector" || true

echo
echo "Fertig. Beispiel-Kiosk-URL:"
echo "  http://studip-test.local/plugins.php/mosesconnector/room_display/index/RAUM_ID"
echo
echo "Hinweis: Plugin-URLs beginnen mit plugins.php/ — nicht dispatch.php/plugin/"
