#!/usr/bin/env bash
# Stud.IP-Proxy als Docker-Container.
#
# Docker legt automatisch DNAT an: Host:PUBLIC_PORT → Container-IP:80 (z. B. 172.17.0.3).
# Der Container-Nginx leitet per proxy_pass weiter zur VM (192.168.122.35) — siehe CONF_DIR.
set -euo pipefail

VM_IP="${VM_IP:-192.168.122.35}"
VM_PORT="${VM_PORT:-80}"
PUBLIC_PORT="${PUBLIC_PORT:-8010}"
CONTAINER_NAME="${CONTAINER_NAME:-studip-test-proxy}"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
CONF_DIR="/etc/studip-test-proxy"

if [[ "${EUID}" -ne 0 ]]; then
    echo "Bitte als root auf dem Debian-Host ausführen."
    exit 1
fi

if ! command -v docker >/dev/null 2>&1; then
    echo "FEHLER: docker nicht gefunden."
    exit 1
fi

echo "Stoppe ggf. natives socat auf :${PUBLIC_PORT}..."
systemctl stop studip-test-8010.service 2>/dev/null || true
systemctl disable studip-test-8010.service 2>/dev/null || true

if ss -tlnp | grep -q ":${PUBLIC_PORT} " && ! docker ps --format '{{.Ports}}' | grep -q "${PUBLIC_PORT}"; then
    echo "WARNUNG: Port ${PUBLIC_PORT} noch belegt:"
    ss -tlnp | grep ":${PUBLIC_PORT} " || true
    read -r -p "Trotzdem fortfahren? [j/N] " ans
    [[ "${ans,,}" == "j" || "${ans,,}" == "y" ]] || exit 1
fi

mkdir -p "${CONF_DIR}"
sed "s/192.168.122.35:80/${VM_IP}:${VM_PORT}/g" \
    "${SCRIPT_DIR}/docker-nginx-studip-proxy.conf" > "${CONF_DIR}/default.conf"

echo "Nginx-Proxy-Ziel (im Container): http://${VM_IP}:${VM_PORT}/"
echo "(iptables DNAT → 172.17.x.x ist nur die Container-Adresse, nicht die VM.)"
echo

docker rm -f "${CONTAINER_NAME}" 2>/dev/null || true

echo "Starte ${CONTAINER_NAME} mit -p ${PUBLIC_PORT}:80 ..."
docker run -d \
    --name "${CONTAINER_NAME}" \
    --restart unless-stopped \
    -p "0.0.0.0:${PUBLIC_PORT}:80" \
    -v "${CONF_DIR}/default.conf:/etc/nginx/conf.d/default.conf:ro" \
    nginx:alpine

sleep 2

CONTAINER_IP="$(docker inspect -f '{{range .NetworkSettings.Networks}}{{.IPAddress}}{{end}}' "${CONTAINER_NAME}")"

echo
echo "=== Kette (von außen bis VM) ==="
echo "  Client → 137.250.225.190:${PUBLIC_PORT}"
echo "         → Docker-DNAT → ${CONTAINER_IP}:80 (nginx im Container)"
echo "         → proxy_pass → ${VM_IP}:${VM_PORT} (Stud.IP-VM)"
iptables -t nat -L DOCKER -n 2>/dev/null | grep "dpt:${PUBLIC_PORT}" || true

echo
echo "=== Tests ==="
curl -sS -o /dev/null -w "Host 127.0.0.1:${PUBLIC_PORT} -> HTTP %{http_code}\n" "http://127.0.0.1:${PUBLIC_PORT}/" || true
docker exec "${CONTAINER_NAME}" wget -q -O /dev/null -S "http://${VM_IP}:${VM_PORT}/" 2>&1 | head -1 \
    || echo "Container → VM: FEHLER (Netzwerk vom Docker-Bridge zur VM prüfen)"

echo
echo "Vom Arbeits-PC (nicht vom Host!):"
echo "  curl -v --connect-timeout 5 http://137.250.225.190:${PUBLIC_PORT}/"
echo
if [[ "${PUBLIC_PORT}" == "8010" ]]; then
    echo "Hinweis: Wenn :8010 extern REFUSED bleibt, aber :8080/:8081 funktionieren,"
    echo "ist Port 8010 vermutlich nicht in der externen Freigabe eingetragen."
    echo "Freien, extern erreichbaren Port wählen (vom Mac testen!), z. B.:"
    echo "  PUBLIC_PORT=8151 sudo bash debian-docker-proxy-studip.sh"
fi
