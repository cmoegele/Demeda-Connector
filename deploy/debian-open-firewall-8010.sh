#!/usr/bin/env bash
# Auf dem Debian-Host: INPUT-Firewall für Port 8010 öffnen (iptables/nft).
# Nötig, wenn ufw deaktiviert ist, aber Docker/iptables trotzdem eingehend blockiert.
set -euo pipefail

PUBLIC_PORT="${PUBLIC_PORT:-8010}"

if [[ "${EUID}" -ne 0 ]]; then
    echo "Bitte als root auf dem Debian-Host ausführen."
    exit 1
fi

echo "Öffne eingehenden TCP-Port ${PUBLIC_PORT}..."

if command -v nft >/dev/null 2>&1 && nft list ruleset >/dev/null 2>&1; then
    if ! nft list ruleset | grep -q "dport ${PUBLIC_PORT}.*accept"; then
        # Tabelle filter INPUT — ggf. anlegen
        nft add table ip filter 2>/dev/null || true
        nft add chain ip filter INPUT '{ type filter hook input priority 0; policy accept; }' 2>/dev/null || true
        nft insert rule ip filter INPUT tcp dport "${PUBLIC_PORT}" accept comment \"studip-test-8010\"
        echo "  nftables: Regel in ip filter INPUT eingefügt"
    else
        echo "  nftables: Regel für :${PUBLIC_PORT} bereits vorhanden"
    fi
fi

if command -v iptables >/dev/null 2>&1; then
    if ! iptables -C INPUT -p tcp --dport "${PUBLIC_PORT}" -j ACCEPT 2>/dev/null; then
        iptables -I INPUT 1 -p tcp --dport "${PUBLIC_PORT}" -j ACCEPT -m comment --comment "studip-test-8010"
        echo "  iptables: INPUT-Regel eingefügt"
    else
        echo "  iptables: Regel für :${PUBLIC_PORT} bereits vorhanden"
    fi

    # Docker kann über DOCKER-USER filtern
    if iptables -L DOCKER-USER >/dev/null 2>&1; then
        if ! iptables -C DOCKER-USER -p tcp --dport "${PUBLIC_PORT}" -j ACCEPT 2>/dev/null; then
            iptables -I DOCKER-USER 1 -p tcp --dport "${PUBLIC_PORT}" -j ACCEPT -m comment --comment "studip-test-8010"
            echo "  iptables: DOCKER-USER-Regel eingefügt"
        fi
    fi
fi

if command -v ufw >/dev/null 2>&1 && ufw status 2>/dev/null | grep -qi 'Status: active'; then
    ufw allow "${PUBLIC_PORT}/tcp" comment 'Stud.IP Test' || true
    ufw reload || true
    echo "  ufw: Port ${PUBLIC_PORT} erlaubt"
else
    echo "  ufw: nicht aktiv (übersprungen)"
fi

echo
echo "INPUT-Policy:"
iptables -L INPUT -n 2>/dev/null | head -3 || true

echo
echo "Test vom Host über die öffentliche IP (falls auf diesem Rechner):"
HOST_IP="${HOST_IP:-137.250.225.190}"
curl -sS -o /dev/null -w "http://${HOST_IP}:${PUBLIC_PORT}/ -> HTTP %{http_code}\n" \
    --connect-timeout 3 "http://${HOST_IP}:${PUBLIC_PORT}/" 2>/dev/null \
    || echo "  (curl über ${HOST_IP} fehlgeschlagen — IP evtl. nicht lokal gebunden)"
