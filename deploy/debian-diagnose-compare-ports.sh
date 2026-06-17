#!/usr/bin/env bash
# Vergleicht funktionierende Docker-Ports mit nativem socat (8010).
set -uo pipefail

PUBLIC_PORT="${PUBLIC_PORT:-8010}"
COMPARE_PORT="${COMPARE_PORT:-8080}"

echo "=== Port-Vergleich: ${PUBLIC_PORT} (Stud.IP) vs ${COMPARE_PORT} (Docker) ==="
echo

echo "1) Lauschende Sockets"
ss -tlnp | grep -E ":${PUBLIC_PORT}|:${COMPARE_PORT} " || true
echo

echo "2) Docker-Container und Port-Mappings"
docker ps --format 'table {{.Names}}\t{{.Ports}}' 2>/dev/null || echo "docker nicht verfügbar"
echo

echo "3) iptables NAT — DOCKER-Kette (PREROUTING für veröffentlichte Container-Ports)"
iptables -t nat -L DOCKER -n -v 2>/dev/null | grep -E "dpt:${PUBLIC_PORT}|dpt:${COMPARE_PORT}|^Chain" || true
echo

echo "4) iptables NAT — PREROUTING (erste Regeln)"
iptables -t nat -L PREROUTING -n -v 2>/dev/null | head -15 || true
echo

echo "5) Lokale Tests"
curl -sS -o /dev/null -w "   :${COMPARE_PORT} -> HTTP %{http_code}\n" --connect-timeout 2 "http://127.0.0.1:${COMPARE_PORT}/" 2>/dev/null || echo "   :${COMPARE_PORT} -> FEHLER"
curl -sS -o /dev/null -w "   :${PUBLIC_PORT} -> HTTP %{http_code}\n" --connect-timeout 2 "http://127.0.0.1:${PUBLIC_PORT}/" 2>/dev/null || echo "   :${PUBLIC_PORT} -> FEHLER"
echo

echo "=== Deutung ==="
echo
echo "Hinweis: :${COMPARE_PORT} lauscht laut ss oft als nativer Prozess (nicht Docker)."
echo "Docker-Ports sind z. B. :8000, :8081, :8082, :8189 (siehe docker ps)."
echo
if iptables -t nat -L DOCKER -n 2>/dev/null | grep -q "dpt:${PUBLIC_PORT}"; then
    echo "- :${PUBLIC_PORT} hat Docker-DNAT → Container-IP (nginx proxy_pass zur VM)"
else
    echo "- :${PUBLIC_PORT} kein Docker-DNAT (natives socat/systemd)"
fi

echo
echo "Wenn Host-Test OK, extern nur bei :${PUBLIC_PORT} REFUSED:"
echo "  → Port-Nummer ${PUBLIC_PORT} ist extern nicht freigegeben (Whitelist vor dem Host)."
echo "  → Lösung: anderen, extern erreichbaren Port nutzen oder IT um Freigabe bitten."
echo
echo "Ports vom Arbeits-PC testen (Beispiel):"
echo "  for p in 8000 8080 8081 8082 8189 8010 8151; do"
echo "    printf \"Port %s: \" \$p; curl -s -o /dev/null -w '%{http_code}\\n' --connect-timeout 2 http://137.250.225.190:\$p/ || echo fail"
echo "  done"
echo
echo "Dann freien Port wählen:"
echo "  PUBLIC_PORT=<port> sudo bash debian-docker-proxy-studip.sh"
