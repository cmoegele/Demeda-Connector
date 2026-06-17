#!/usr/bin/env bash
# Auf dem Debian-Host (137.250.225.190) ausführen.
# Leitet externen Port 8010 auf die Stud.IP-VM (192.168.122.35:80) weiter.
#
# Voraussetzung: IP-Forwarding aktiv (echo 1 > /proc/sys/net/ipv4/ip_forward)
set -euo pipefail

PUBLIC_PORT="${PUBLIC_PORT:-8010}"
VM_IP="${VM_IP:-192.168.122.35}"
VM_PORT="${VM_PORT:-80}"
WAN_IFACE="${WAN_IFACE:-}"

if [[ "${EUID}" -ne 0 ]]; then
    echo "Bitte als root auf dem Debian-Host ausführen."
    exit 1
fi

if [[ -z "${WAN_IFACE}" ]]; then
    WAN_IFACE="$(ip -4 route show default | awk '{print $5; exit}')"
fi

echo "WAN-Interface: ${WAN_IFACE}"
echo "Weiterleitung: *:${PUBLIC_PORT} -> ${VM_IP}:${VM_PORT}"

sysctl -w net.ipv4.ip_forward=1
grep -q '^net.ipv4.ip_forward=1' /etc/sysctl.d/99-studip-forward.conf 2>/dev/null \
    || echo 'net.ipv4.ip_forward=1' > /etc/sysctl.d/99-studip-forward.conf

if command -v nft >/dev/null 2>&1 && nft list ruleset >/dev/null 2>&1; then
    echo "Nutze nftables..."
    nft add table ip studip_nat 2>/dev/null || true
    nft add chain ip studip_nat prerouting '{ type nat hook prerouting priority -100; }' 2>/dev/null || true
    nft add chain ip studip_nat postrouting '{ type nat hook postrouting priority 100; }' 2>/dev/null || true
    nft add rule ip studip_nat prerouting tcp dport "${PUBLIC_PORT}" counter dnat to "${VM_IP}:${VM_PORT}" 2>/dev/null || \
        nft insert rule ip studip_nat prerouting tcp dport "${PUBLIC_PORT}" counter dnat to "${VM_IP}:${VM_PORT}"
    nft add rule ip studip_nat postrouting ip daddr "${VM_IP}" tcp dport "${VM_PORT}" counter masquerade 2>/dev/null || true
    echo "nftables-Regeln gesetzt (Tabelle studip_nat)."
else
    echo "Nutze iptables..."
    iptables -t nat -C PREROUTING -p tcp --dport "${PUBLIC_PORT}" -j DNAT --to-destination "${VM_IP}:${VM_PORT}" 2>/dev/null \
        || iptables -t nat -A PREROUTING -p tcp --dport "${PUBLIC_PORT}" -j DNAT --to-destination "${VM_IP}:${VM_PORT}"
    iptables -C FORWARD -p tcp -d "${VM_IP}" --dport "${VM_PORT}" -j ACCEPT 2>/dev/null \
        || iptables -A FORWARD -p tcp -d "${VM_IP}" --dport "${VM_PORT}" -j ACCEPT
    iptables -t nat -C POSTROUTING -p tcp -d "${VM_IP}" --dport "${VM_PORT}" -j MASQUERADE 2>/dev/null \
        || iptables -t nat -A POSTROUTING -p tcp -d "${VM_IP}" --dport "${VM_PORT}" -j MASQUERADE
    echo "iptables-Regeln gesetzt."
    echo "Hinweis: Für Persistenz iptables-persistent oder nftables-Save einrichten."
fi

echo
echo "Externer Zugriff (nach Freigabe in Firewall/Router):"
echo "  http://137.250.225.190:${PUBLIC_PORT}/"
echo
echo "Kiosk-Beispiel:"
echo "  http://137.250.225.190:${PUBLIC_PORT}/plugins.php/mosesconnector/tools/room_displays"
