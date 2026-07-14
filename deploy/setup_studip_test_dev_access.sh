#!/usr/bin/env bash
# Einmal-Setup: Entwickler-Zugriff auf /var/www/studip-test (Git + Dateien) bei Apache www-data.
#
# Behebt u. a.:
#   fatal: detected dubious ownership in repository at '/var/www/studip-test'
#
# Ausführung (einmal pro VM):
#   sudo bash deploy/setup_studip_test_dev_access.sh
#
set -euo pipefail

STUDIP_PATH="${STUDIP_PATH:-/var/www/studip-test}"
DEV_USER="${SUDO_USER:-${USER:-}}"

if [[ "${EUID:-$(id -u)}" -ne 0 ]]; then
    echo "Bitte mit sudo ausführen: sudo bash $0" >&2
    exit 1
fi

if [[ -z "$DEV_USER" || "$DEV_USER" == "root" ]]; then
    echo "SUDO_USER ist leer — bitte als normaler Benutzer mit sudo starten." >&2
    exit 1
fi

if [[ ! -d "$STUDIP_PATH" ]]; then
    echo "Stud.IP-Pfad nicht gefunden: $STUDIP_PATH" >&2
    exit 1
fi

echo "→ Stud.IP-Pfad: $STUDIP_PATH"
echo "→ Entwickler:   $DEV_USER"

if id www-data &>/dev/null; then
    if ! id -nG "$DEV_USER" | tr ' ' '\n' | grep -qx www-data; then
        echo "→ Benutzer $DEV_USER zur Gruppe www-data hinzufügen …"
        usermod -aG www-data "$DEV_USER"
        NEED_RELOGIN=1
    else
        echo "→ $DEV_USER ist bereits in Gruppe www-data."
    fi
fi

echo "→ Besitzer $DEV_USER:www-data, Gruppenrechte für Apache …"
chown -R "$DEV_USER":www-data "$STUDIP_PATH"
find "$STUDIP_PATH" -type d -exec chmod 2775 {} \;
find "$STUDIP_PATH" -type f -exec chmod 664 {} \;
# Ausführbare Skripte/CLI
find "$STUDIP_PATH" -type f \( -name '*.sh' -o -path '*/cli/studip' \) -exec chmod 775 {} \; 2>/dev/null || true

HOME_DIR="$(getent passwd "$DEV_USER" | cut -d: -f6)"
if [[ -n "$HOME_DIR" && -d "$HOME_DIR" ]]; then
    echo "→ Git safe.directory für $DEV_USER …"
    if ! sudo -u "$DEV_USER" git config --global --get-all safe.directory 2>/dev/null | grep -Fxq "$STUDIP_PATH"; then
        sudo -u "$DEV_USER" git config --global --add safe.directory "$STUDIP_PATH"
    else
        echo "  (bereits eingetragen)"
    fi
fi

echo
echo "Fertig."
echo "  Besitzer: $DEV_USER:www-data (Verzeichnisse 2775, Dateien 664)"
echo "  Git:      safe.directory → $STUDIP_PATH"
if [[ "${NEED_RELOGIN:-0}" == 1 ]]; then
    echo
    echo "Hinweis: Gruppe www-data wurde neu gesetzt — einmal ab- und wieder anmelden"
    echo "         (oder 'newgrp www-data'), damit die Gruppe aktiv ist."
fi
echo
echo "Test:"
echo "  git -C $STUDIP_PATH status -sb"
