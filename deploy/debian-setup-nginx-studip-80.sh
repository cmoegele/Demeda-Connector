#!/usr/bin/env bash
# Stud.IP über Port 80 erreichbar machen (wenn Uni-Firewall :8010 blockiert).
# Nutzt server_name = Host-IP — andere Webdienste auf :80 mit anderem server_name bleiben.
set -euo pipefail

VM_IP="${VM_IP:-192.168.122.35}"
VM_PORT="${VM_PORT:-80}"
HOST_IP="${HOST_IP:-137.250.225.190}"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
NONINTERACTIVE="${NONINTERACTIVE:-0}"

if [[ "${EUID}" -ne 0 ]]; then
    echo "Bitte als root auf dem Debian-Host ausführen."
    exit 1
fi

echo "Stud.IP-Proxy: Anfragen an http://${HOST_IP}/ → VM ${VM_IP}:${VM_PORT}"
echo "(Port 8010 ist von außen oft geblockt — Port 80 meist erlaubt.)"
echo

if [[ "$NONINTERACTIVE" != "1" ]]; then
    read -r -p "Fortfahren? [j/N] " ans
    [[ "${ans,,}" == "j" || "${ans,,}" == "y" ]] || exit 0
fi

if ! command -v nginx >/dev/null 2>&1; then
    if DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends nginx 2>/dev/null; then
        :
    else
        # Docker-Repo kann apt blockieren — wie bei socat
        for f in /etc/apt/sources.list.d/docker*.list; do
            [[ -f "$f" ]] && mv "$f" "${f}.studip-bak"
        done
        apt-get update -qq || true
        DEBIAN_FRONTEND=noninteractive apt-get install -y nginx
        for f in /etc/apt/sources.list.d/*.studip-bak; do
            [[ -f "$f" ]] && mv "$f" "${f%.studip-bak}"
        done
    fi
fi

sed "s/192.168.122.35:80/${VM_IP}:${VM_PORT}/g; s/137.250.225.190/${HOST_IP}/g" \
    "${SCRIPT_DIR}/debian-nginx-studip-80.conf" > /etc/nginx/sites-available/studip-test

ln -sf /etc/nginx/sites-available/studip-test /etc/nginx/sites-enabled/studip-test
nginx -t
systemctl enable nginx 2>/dev/null || true
systemctl restart nginx

echo
echo "=== Tests auf dem Host ==="
curl -sS -o /dev/null -w "VM direkt:              HTTP %{http_code}\n" "http://${VM_IP}:${VM_PORT}/" || true
curl -sS -o /dev/null -w "Proxy (Host-Header IP): HTTP %{http_code}\n" -H "Host: ${HOST_IP}" "http://127.0.0.1/" || true

echo
echo "=== Vom Arbeits-PC (NICHT vom Host) testen ==="
echo "  curl -v --connect-timeout 5 http://${HOST_IP}/"
echo
echo "Stud.IP-URL für Tester:"
echo "  http://${HOST_IP}/"
echo "  http://${HOST_IP}/plugins.php/mosesconnector/tools/room_displays"
