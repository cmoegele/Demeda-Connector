#!/usr/bin/env bash
# Auf dem Debian-Host (137.250.225.190) ausführen.
# Einfacher als reines NAT: ein Prozess lauscht auf 0.0.0.0:8010 und leitet zur VM weiter.
set -euo pipefail

VM_IP="${VM_IP:-192.168.122.35}"
VM_PORT="${VM_PORT:-80}"
PUBLIC_PORT="${PUBLIC_PORT:-8010}"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

if [[ "${EUID}" -ne 0 ]]; then
    echo "Bitte als root auf dem Debian-Host ausführen."
    exit 1
fi

disable_broken_apt_sources() {
    local f count=0
    for f in /etc/apt/sources.list.d/*.list /etc/apt/sources.list.d/*.sources; do
        [[ -f "$f" ]] || continue
        if grep -qiE 'download\.docker\.com' "$f" 2>/dev/null; then
            if [[ ! -f "${f}.studip-setup-bak" ]]; then
                mv "$f" "${f}.studip-setup-bak"
                echo "  apt-Quelle vorübergehend deaktiviert: $f" >&2
                count=$((count + 1))
            fi
        fi
    done
    echo "$count"
}

restore_apt_sources() {
    local f
    for f in /etc/apt/sources.list.d/*.studip-setup-bak; do
        [[ -f "$f" ]] || continue
        mv "$f" "${f%.studip-setup-bak}"
    done
}

ensure_socat() {
    if command -v socat >/dev/null 2>&1; then
        echo "socat bereits vorhanden: $(command -v socat)"
        return 0
    fi

    echo "Installiere socat..."

    # Ohne apt-get update — funktioniert, wenn Paketindex noch aktuell genug ist.
    if DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends socat 2>/dev/null; then
        return 0
    fi

    echo "Direkte Installation fehlgeschlagen — apt-get update (ohne defekte Docker/Trixie-Repos)..."
    local disabled_count
    disabled_count="$(disable_broken_apt_sources)"

    if ! apt-get update -qq; then
        if [[ "$disabled_count" -eq 0 ]]; then
            echo "apt-get update fehlgeschlagen — deaktiviere verdächtige Drittanbieter-Repos..."
            disabled_count="$(disable_broken_apt_sources)"
            apt-get update -qq
        else
            echo "FEHLER: apt-get update schlägt weiterhin fehl."
            restore_apt_sources
            exit 1
        fi
    fi

    DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends socat
    restore_apt_sources

    command -v socat >/dev/null 2>&1 || {
        echo "FEHLER: socat nicht installierbar."
        echo "Manuell: apt-get install socat"
        echo "Oder Alternative ohne socat: bash debian-port-forward-8010.sh"
        exit 1
    }
}

ensure_socat

echo "Test VM von Host aus..."
curl -sS -o /dev/null -w "VM http://${VM_IP}:${VM_PORT} -> HTTP %{http_code}\n" "http://${VM_IP}:${VM_PORT}/" \
    || { echo "FEHLER: VM nicht erreichbar. Zuerst VM/Apache prüfen."; exit 1; }

sed "s/192.168.122.35:80/${VM_IP}:${VM_PORT}/g; s/8010/${PUBLIC_PORT}/g" \
    "${SCRIPT_DIR}/debian-socat-8010.service" > /etc/systemd/system/studip-test-8010.service

systemctl daemon-reload
systemctl enable --now studip-test-8010.service

if command -v ufw >/dev/null 2>&1; then
    ufw allow "${PUBLIC_PORT}/tcp" comment 'Stud.IP Test socat' || true
    ufw reload || true
fi

# ufw oft deaktiviert — trotzdem iptables/nft öffnen (Docker etc.)
bash "${SCRIPT_DIR}/debian-open-firewall-8010.sh" || true

echo
echo "Listener auf Host:"
ss -tlnp | grep ":${PUBLIC_PORT} " || true

echo
echo "Test lokal auf Host:"
curl -sS -o /dev/null -w "http://127.0.0.1:${PUBLIC_PORT}/ -> HTTP %{http_code}\n" "http://127.0.0.1:${PUBLIC_PORT}/" || true

echo
echo "Fertig. Extern testen:"
echo "  http://137.250.225.190:${PUBLIC_PORT}/"
