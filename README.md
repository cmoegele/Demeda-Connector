# Demeda-Connector

Stud.IP-Plugin zur Anbindung von **Moses** (Planungstool EMS) mit Erweiterungen für **Raumdisplays (Kiosk)**, **CSV-Import** und **Gebäude/Raum-Import**.

> **Hinweis:** Der Stud.IP-interne Plugin-Name bleibt `Moses-Connector` (Kompatibilität mit Moses-API und bestehenden Installationen). **Demeda-Connector** ist der Projekt- und Distributionsname dieses Repositories.

Basis: [Moses-Connector](https://github.com/uniol-development/MosesConnector) v1.7.0 (Universität Oldenburg, UOL) — erweitert für den Betrieb bei Demeda / Universität Augsburg.

## Funktionen

| Bereich | Beschreibung |
|---------|--------------|
| Moses-API | Import von Studiengängen, Veranstaltungen, Räumen, Basisgruppen |
| Digicampus-Bridge (CLI) | Moses-Stundenplan → Digicampus OpenAPI `singledates` ohne Stud.IP-Plugin |
| Raumdisplay (Kiosk) | Wochenraster, Terminblöcke, Detail-Modal, Uni-Augsburg-CI |
| Moses-CSV-Import | Belegungsdaten für Kiosk (`resource_bookings` + Intervalle) |
| Gebäude/Raum-Import | Parser/Importer für Moses-Gebäude-Raum-Exporte |
| Admin-Tools | Raumdisplays, CSV-Upload, LGB-Raum-Seeding, öffentliche Raumpläne |

## Voraussetzungen

- **Stud.IP** ≥ 5.0 (getestet mit Testinstanz unter `/var/www/studip-test`)
- **PHP** 8.x mit PDO/MySQL, CLI-Zugriff
- **MySQL/MariaDB** — Stud.IP-Datenbank
- **Apache** (oder nginx) mit `mod_rewrite` / Stud.IP-Standardsetup
- Optional: Moses-API-Zugangsdaten für Live-Import

## Schnellinstallation

```bash
git clone https://github.com/cmoegele/Demeda-Connector.git
cd Demeda-Connector

# Umgebungsvariablen (Beispiel)
export STUDIP_PATH=/var/www/studip-test
export DB_STUDIP_HOST=localhost
export DB_STUDIP_DATABASE=studip
export DB_STUDIP_USER=studip
export DB_STUDIP_PASSWORD='IhrPasswort'

sudo -E bash scripts/install-studip-plugin.sh
```

Details: [docs/INSTALLATION.md](docs/INSTALLATION.md)

## Plugin-URLs (nach Installation)

| Ziel | URL |
|------|-----|
| Admin Import | `/plugins.php/mosesconnector/admin/import` |
| Einstellungen | `/plugins.php/mosesconnector/admin/index` |
| Tools / Raumdisplays | `/plugins.php/mosesconnector/tools/room_displays` |
| Kiosk (Raum) | `/plugins.php/mosesconnector/room_display/index/{RAUM_ID}` |

`{RAUM_ID}` = Stud.IP-Ressourcen-ID des Raums (32 Zeichen).

## Demo-Daten (optional)

```bash
# Semester SoSe 2026 in Stud.IP anlegen
php cli/seed_sose_2026_semester.php

# Kiosk-Demo: Studienbereiche Humanmedizin + dichte Belegung (SR1.2, SR1.3, 01.003)
php cli/seed_kiosk_demo.php 4

# Gebäude/Räume aus Moses-Textdatei
php cli/import_moses_gebaeude_raum.php /pfad/zu/Moses_Gebaude_Raum.txt

# CSV-Belegung für Kiosk (alle Semester-CSVs)
php cli/import_all_moses_csv_schedules.php
```

## Verzeichnisstruktur

```text
Demeda-Connector/
├── MosesConnector.php      # Plugin-Hauptklasse (Stud.IP-Name unverändert)
├── plugin.manifest
├── controllers/            # Admin, Tools, Room-Display
├── lib/                    # Moses-API, Importer, RoomDisplay
├── views/
├── assets/                 # Kiosk-CSS/JS, Admin-Assets
├── migrations/
├── cli/                    # DB-Setup, Import, Deploy-Helfer
├── scripts/                # Stud.IP-Installation (Einstieg)
├── deploy/                 # Apache/Netzwerk (optional)
└── docs/
```

## Netzwerk / externer Zugriff

Optional für Testinstanzen im LAN: [docs/NETZWERK_ZUGRIFF.md](docs/NETZWERK_ZUGRIFF.md)

## Entwicklung

Internes Änderungsprotokoll für Folge-Chats: [docs/CHAT_KONTEXT.md](docs/CHAT_KONTEXT.md)

## Lizenz / Urheber

Ausgangscode: Moses-Connector, Universität Oldenburg (UOL).  
Erweiterungen in diesem Repository: Demeda / Universität Augsburg.

Bei Veröffentlichung die Lizenz des Originalprojekts beachten.
