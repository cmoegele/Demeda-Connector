#!/usr/bin/env bash
# Auf dem Debian-Host: Diagnose warum Port 8010 extern nicht erreichbar ist.
set -uo pipefail

PUBLIC_PORT="${PUBLIC_PORT:-8010}"
VM_IP="${VM_IP:-192.168.122.35}"
VM_PORT="${VM_PORT:-80}"
HOST_IP="${HOST_IP:-137.250.225.190}"

echo "=== Stud.IP Port ${PUBLIC_PORT} — externe Erreichbarkeit ==="
echo

echo "1) Listener"
ss -tlnp | grep ":${PUBLIC_PORT} " || echo "   FEHLER: nichts lauscht auf :${PUBLIC_PORT}"
echo

echo "2) Lokale Tests"
curl -sS -o /dev/null -w "   127.0.0.1:${PUBLIC_PORT} -> HTTP %{http_code}\n" \
    --connect-timeout 2 "http://127.0.0.1:${PUBLIC_PORT}/" 2>/dev/null || echo "   127.0.0.1:${PUBLIC_PORT} -> FEHLER"
curl -sS -o /dev/null -w "   ${HOST_IP}:${PUBLIC_PORT} -> HTTP %{http_code}\n" \
    --connect-timeout 2 "http://${HOST_IP}:${PUBLIC_PORT}/" 2>/dev/null || echo "   ${HOST_IP}:${PUBLIC_PORT} -> FEHLER (IP evtl. nicht lokal)"
curl -sS -o /dev/null -w "   VM ${VM_IP}:${VM_PORT} -> HTTP %{http_code}\n" \
    --connect-timeout 2 "http://${VM_IP}:${VM_PORT}/" 2>/dev/null || echo "   VM -> FEHLER"
echo

echo "3) IP-Adressen dieses Hosts"
ip -4 addr show | awk '/inet / {print "   " $2 " dev " $NF}'
echo

echo "4) ufw"
if command -v ufw >/dev/null 2>&1; then
    ufw status verbose 2>/dev/null | head -20 || ufw status 2>/dev/null || echo "   (kein ufw)"
else
    echo "   nicht installiert"
fi
echo

echo "5) iptables INPUT (erste Regeln + Policy)"
iptables -L INPUT -n -v --line-numbers 2>/dev/null | head -15 || echo "   iptables nicht verfügbar"
echo

echo "6) iptables DOCKER-USER (falls Docker)"
iptables -L DOCKER-USER -n -v --line-numbers 2>/dev/null | head -10 || echo "   keine DOCKER-USER-Kette"
echo

echo "7) nftables filter INPUT"
if command -v nft >/dev/null 2>&1; then
    nft list chain ip filter INPUT 2>/dev/null | head -20 || echo "   keine ip filter INPUT-Kette"
else
    echo "   nft nicht installiert"
fi
echo

echo "8) systemd Dienst"
systemctl is-active studip-test-8010.service 2>/dev/null || echo "   studip-test-8010.service nicht aktiv"
echo

echo "=== Auswertung ==="
echo
if ss -tln | grep -q ":${PUBLIC_PORT} "; then
    echo "- socat/Listener: OK"
else
    echo "- socat/Listener: FEHLT → sudo bash debian-setup-socat-8010.sh"
fi

if curl -sS -o /dev/null --connect-timeout 2 "http://127.0.0.1:${PUBLIC_PORT}/" 2>/dev/null; then
    echo "- Lokal (127.0.0.1): OK"
else
    echo "- Lokal (127.0.0.1): FEHLER"
fi

echo
echo "Wenn lokal OK, extern REFUSED/TIMEOUT:"
echo "  → sudo bash debian-open-firewall-8010.sh"
echo
echo "Wenn danach extern immer noch TIMEOUT (nicht REFUSED):"
echo "  Zentrale Uni-/Netzwerk-Firewall blockiert Port ${PUBLIC_PORT}."
echo "  Workaround: nginx auf Port 80 (oft frei) — siehe deploy/debian-setup-nginx-studip-80.sh"
echo
echo "Externer Test vom Client-Rechner:"
echo "  curl -v --connect-timeout 5 http://${HOST_IP}:${PUBLIC_PORT}/"
echo "  REFUSED = Host lehnt ab (iptables/socat)"
echo "  TIMEOUT = Pakete werden unterwegs verworfen (Netzwerk-Firewall)"
