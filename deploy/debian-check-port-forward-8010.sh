#!/usr/bin/env bash
# Auf dem Debian-Host ausführen: prüft, ob die Portweiterleitung funktioniert.
set -euo pipefail

PUBLIC_PORT="${PUBLIC_PORT:-8010}"
VM_IP="${VM_IP:-192.168.122.35}"
VM_PORT="${VM_PORT:-80}"

echo "1) VM erreichbar?"
ping -c 1 -W 1 "${VM_IP}" >/dev/null && echo "   OK: ping ${VM_IP}" || echo "   WARN: ping fehlgeschlagen"

echo "2) VM-Webserver erreichbar?"
curl -sS -o /dev/null -w "   HTTP %{http_code} von http://${VM_IP}:${VM_PORT}/\n" "http://${VM_IP}:${VM_PORT}/" || true

echo "3) Port ${PUBLIC_PORT} lokal am Host offen?"
ss -tln | awk '{print $4}' | grep -q ":${PUBLIC_PORT}$" && echo "   OK: LISTEN :${PUBLIC_PORT}" || echo "   INFO: kein LISTEN-Socket nötig (NAT PREROUTING funktioniert trotzdem)"

echo "4) NAT-Regeln vorhanden (nftables/iptables)?"
if command -v nft >/dev/null 2>&1 && nft list ruleset >/dev/null 2>&1; then
  nft list table ip studip_nat >/dev/null 2>&1 && echo "   OK: nft table ip studip_nat vorhanden" || echo "   WARN: nft table ip studip_nat fehlt"
else
  iptables -t nat -S PREROUTING 2>/dev/null | grep -q "dport ${PUBLIC_PORT}.*DNAT.*${VM_IP}:${VM_PORT}" \
    && echo "   OK: iptables DNAT-Regel gefunden" || echo "   WARN: iptables DNAT-Regel fehlt"
fi

echo
echo "Wenn Firewall offen ist, sollte extern funktionieren:"
echo "  http://137.250.225.190:${PUBLIC_PORT}/"
