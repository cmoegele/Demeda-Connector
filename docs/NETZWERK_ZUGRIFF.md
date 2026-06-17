# Stud.IP-Testinstanz im Netzwerk freigeben

## Architektur

```
Internet/LAN  -->  Debian-Host 137.250.225.190:8010
                         |
                         | Portweiterleitung (NAT)
                         v
                   Ubuntu-VM 192.168.122.35:80 (Apache / Stud.IP)
```

## Schritt 1 — Ubuntu-VM (diese Maschine)

Apache lauscht bereits auf Port 80 (`*:80`).

```bash
sudo bash /home/moegelch-test/Downloads/MosesConnector-master/deploy/setup_vm_network_access.sh
```

Test im LAN (von einem anderen Rechner im gleichen Netz wie der Host):

```text
http://192.168.122.35/
```

## Schritt 2 — Debian-Host (Virtualisierungs-Server)

**Empfohlen (einfacher, bei Docker/ufw zuverlässiger):** socat-Proxy

```bash
# Skripte vom VM-Projekt auf den Debian-Host kopieren, dann:
sudo bash debian-setup-socat-8010.sh
```

Das Skript installiert `socat` **ohne** kaputte Drittanbieter-Repos (z. B. `download.docker.com` für Trixie) zu blockieren — diese werden nur kurz deaktiviert, falls `apt-get update` nötig ist.

Falls `socat` schon installiert ist, wird kein `apt-get update` ausgeführt.

**Alternative ohne socat:** reines NAT (iptables/nft)

```bash
sudo PUBLIC_PORT=8010 VM_IP=192.168.122.35 bash debian-port-forward-8010.sh
```

**Wichtig:** `ufw allow 8010/tcp` gehört auf den **Debian-Host**, nicht auf die Ubuntu-VM.

## Schritt 3 — Firewall (Host)

ufw ist auf dem Host oft **deaktiviert** — dann blockiert trotzdem **iptables** (z. B. durch Docker):

```bash
sudo bash debian-open-firewall-8010.sh
```

Mit aktivem ufw zusätzlich:

```bash
sudo ufw allow 8010/tcp comment 'Stud.IP Test'
```

Falls ein externer Router davor liegt: dort ebenfalls **8010 → 137.250.225.190:8010** freigeben.

## Warum `172.17.0.3:80` in iptables (nicht `192.168.122.35`)?

Bei `docker run -p 8010:80` erzeugt Docker automatisch:

```text
Host :8010  →  DNAT  →  Container-IP :80  (z. B. 172.17.0.3)
                              ↓
                    nginx proxy_pass
                              ↓
                    VM 192.168.122.35:80
```

Die VM-IP steht in `/etc/studip-test-proxy/default.conf` (proxy_pass), nicht in der iptables-Zeile.

## Port 8010 extern REFUSED, aber 8080/8081 funktionieren?

Dann ist **nicht** socat vs. Docker das Problem, sondern **Port 8010 fehlt in der externen Freigabe** (Gateway/IT-Whitelist). Das bestätigt der Docker-Test: auch mit Docker-DNAT bleibt :8010 extern tot.

**Vorgehen:** Vom Arbeits-PC Ports testen, freien wählen:

```bash
for p in 8000 8080 8081 8082 8189 8151 8502 8010; do
  printf "Port %s: " "$p"
  curl -s -o /dev/null -w '%{http_code}\n' --connect-timeout 2 "http://137.250.225.190:$p/" || echo fail
done
```

Dann auf dem Host (Beispiel Port 8151, nur wenn extern OK und auf Host frei):

```bash
PUBLIC_PORT=8151 sudo bash debian-docker-proxy-studip.sh
```

Oder IT: **8010** wie **8080** für `137.250.225.190` freischalten.

## Workaround A: Docker-Proxy

Wenn andere Docker-Ports von außen funktionieren, aber natives **socat** auf :8010 nicht:
Docker nutzt **PREROUTING/DNAT** — ein anderer Pfad als systemd/socat.

```bash
sudo bash debian-diagnose-compare-ports.sh
sudo bash debian-docker-proxy-studip.sh
```

Vom Arbeits-PC erneut testen. Falls :8010 weiterhin **REFUSED**: Port ist vermutlich
**nicht in der externen Freigabe** registriert (8080/8151/8502 schon). Dann:

```bash
# Freien, bereits von außen erreichbaren Port wählen, z. B. 8503:
PUBLIC_PORT=8503 sudo bash debian-docker-proxy-studip.sh
```

oder IT bitten, **8010** wie **8080** freizuschalten.

## Workaround B: Port 80 (nginx, wenn :8010 von außen REFUSED)

Vom Arbeits-PC prüfen, ob Port 80 offen ist:

```bash
curl -v --connect-timeout 5 http://137.250.225.190/
```

Wenn das antwortet (nicht refused), auf dem **Debian-Host**:

```bash
sudo NONINTERACTIVE=1 bash debian-setup-nginx-studip-80.sh
```

Tester-URL dann **ohne** Port:

```text
http://137.250.225.190/
```

Der nginx-Block gilt nur für `server_name 137.250.225.190` — andere Dienste auf :80 mit anderem Namen bleiben unberührt.

## Zugriff für Tester

| Ziel | URL |
|------|-----|
| Stud.IP Start | `http://137.250.225.190:8010/` |
| Moses-Tools | `http://137.250.225.190:8010/plugins.php/mosesconnector/tools/room_displays` |
| Kiosk (Beispiel SR1.3) | `http://137.250.225.190:8010/plugins.php/mosesconnector/room_display/index/0695983cc2210b82aa72c36a9184283d` |

Stud.IP erzeugt Links aus dem `Host`-Header — **kein** `studip-test.local` in `/etc/hosts` nötig, wenn über die öffentliche IP:Port zugegriffen wird.

## Hinweise

- Nur **HTTP** (Testinstanz), kein HTTPS — für kurze interne Tests ok.
- CSV-/Kiosk-Daten liegen in der VM-Datenbank; Portweiterleitung ändert daran nichts.
- Spätere Migration: Apache+Stud.IP auf eigene Ubuntu-VM mit direkter IP oder Reverse-Proxy (nginx/Caddy) mit TLS.

### Zwei Netzwerk-Interfaces auf dem Host

| Interface | IP | Typischer Zugriff |
|-----------|-----|-------------------|
| `enp0s31f6` | `137.250.225.190` | Uni-Netz / von außen |
| `enp3s0` | `192.168.88.149` | internes LAN (`192.168.88.0/24`) |

Tester im **gleichen LAN** wie `enp3s0` können direkt testen:

```text
http://192.168.88.149:8010/
```

`curl` **auf dem Host** gegen `137.250.225.190:8010` ist **kein** externer Test (Hairpin). Extern prüfen nur von einem **anderen Rechner** (nicht Host, nicht VM).

## Fehlersuche

| Symptom | Prüfung |
|---------|---------|
| Lokal OK, extern `REFUSED` nur bei :8010 | Oft: Port nicht in externer Freigabe **oder** socat ≠ Docker-DNAT → `debian-docker-proxy-studip.sh` |
| Lokal OK, extern `TIMEOUT` | Pakete werden unterwegs verworfen (ebenfalls Netzwerk-Firewall) |
| `apt-get update` / Docker Trixie Release fehlt | Skript deaktiviert Docker-Listen kurz; oder manuell: `sudo apt-get install socat` nach Deaktivierung von `/etc/apt/sources.list.d/docker*.list` |
| `ERR_CONNECTION_REFUSED` auf :8010 | Auf **Debian-Host**: `ss -tlnp \| grep 8010` — muss LISTEN zeigen; sonst `debian-setup-socat-8010.sh` |
| VM nicht erreichbar | `ping 192.168.122.35` vom Debian-Host |
| Port 8010 offen, aber Timeout | iptables/nft + `sysctl net.ipv4.ip_forward` |
| Apache 404 | `curl -I http://192.168.122.35/` auf dem Host |
| Stud.IP Login ok, Plugins 403 | Benutzer braucht Rolle / `nobody` für Kiosk-URLs |

### Diagnose vom Debian-Host

```bash
curl -I http://192.168.122.35/          # VM ok?
ss -tlnp | grep 8010                    # lauscht etwas auf 8010?
curl -I http://127.0.0.1:8010/        # Weiterleitung lokal ok?
curl -I http://137.250.225.190:8010/  # über Host-IP lokal ok?
sudo bash debian-diagnose-external-8010.sh
sudo bash debian-open-firewall-8010.sh
```
