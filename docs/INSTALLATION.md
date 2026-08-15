# Stud.IP-Installation — Demeda-Connector

## 1. Stud.IP-Basis

Eine funktionierende Stud.IP-Installation mit:

- Webroot z. B. `/var/www/studip-test`
- Datenbank `studip` mit Benutzer `studip`
- Apache-Site für den Hostnamen (z. B. `studip-test.local`)

### Apache (VM / Testserver)

```bash
sudo bash deploy/setup_vm_network_access.sh
```

Konfiguration: `deploy/studip-test-network.conf`

## 2. Repository klonen

```bash
sudo mkdir -p /opt/demeda
sudo git clone https://github.com/cmoegele/Demeda-Connector.git /opt/demeda/Demeda-Connector
sudo chown -R "$USER":www-data /opt/demeda/Demeda-Connector
```

Alternativ: Entwicklungskopie aus einem beliebigen Pfad — das Install-Skript legt einen Symlink an.

## 3. Umgebungsvariablen

| Variable | Standard | Beschreibung |
|----------|----------|--------------|
| `STUDIP_PATH` | `/var/www/studip-test` | Stud.IP-Installationsverzeichnis |
| `DB_STUDIP_HOST` | `localhost` | DB-Host |
| `DB_STUDIP_DATABASE` | `studip` | Datenbankname |
| `DB_STUDIP_USER` | `studip` | DB-Benutzer |
| `DB_STUDIP_PASSWORD` | *(leer)* | DB-Passwort — **Pflicht setzen** |

```bash
export STUDIP_PATH=/var/www/studip-test
export DB_STUDIP_PASSWORD='IhrSicheresPasswort'
```

## 4. Plugin installieren

```bash
cd /opt/demeda/Demeda-Connector   # oder Ihr Plugin-Pfad
sudo -E bash scripts/install-studip-plugin.sh
```

Das Skript:

1. setzt Dateirechte für `www-data`
2. erstellt Symlink  
   `public/plugins_packages/UOL/MosesConnector` → Plugin-Verzeichnis
3. führt `cli/pdo_install.php` aus (Tabellen, Config, Plugin-Eintrag)
4. registriert und aktiviert das Plugin über `cli/studip`

## 5. Manuelle Schritte in Stud.IP

1. Als Root-Admin anmelden
2. **Administration → Plugins** — „Moses-Connector“ sollte aktiv sein
3. **Moses-Schnittstelle → Einstellungen** — Moses-API-URL, Token, Räume konfigurieren
4. **Moses-Schnittstelle → Tools → Raumdisplays** — Kiosk-Links kopieren

## 6. Rollen

Das Plugin legt die Admin-Rolle `MosesConnector::Admin` an. Nutzer in der Plugin-Nutzerverwaltung erhalten Zugriff auf Admin und Tools.

Öffentliche Kiosk-URLs (`room_display`) sind ohne Login erreichbar, sofern der Raum in Stud.IP existiert.

## 7. Demo- und Importdaten

### Semester (für Dropdown / Filter)

```bash
php cli/seed_sose_2026_semester.php
```

### Gebäude und Räume

```bash
php cli/import_moses_gebaeude_raum.php /pfad/zu/Moses_Gebaude_Raum.txt
```

### Kiosk-Belegung aus Moses-CSV

Einzeldatei:

```bash
php cli/import_moses_csv_schedule.php /pfad/zu/Moses-export-2.Sem.SoSe2026.csv
```

Alle Semester-CSVs im Projektordner:

```bash
php cli/import_all_moses_csv_schedules.php
```

Oder über **Tools → Moses-CSV importieren** (Web-Upload).

### Kiosk-Demo (dichte Belegung, Studienbereiche Humanmedizin)

```bash
php cli/seed_kiosk_demo.php --until=2026-09-30
```

Legt an:

- **Studienbereiche** unter „Humanmedizin“ — *Administration → Veranstaltungshierarchie*
- **12 Demo-Veranstaltungen** `MED-DEMO-001` … `012` (Einrichtung Humanmedizin, SoSe 2026)
- **Kiosk-Termine** in **SR1.2**, **SR1.3**, **01.003** (4 Wochen, Mo–Fr, mehrere Blöcke/Tag)

> **Wichtig:** Der Kiosk liest `resource_bookings` und `resource_booking_intervals`.
> Der Veranstaltungs-Stundenplan in Stud.IP nutzt `CourseDate` — dafür ist der Moses-API-Import nötig.

## 8. Fehlersuche

| Problem | Lösung |
|---------|--------|
| Plugin 404 | URL muss mit `plugins.php/mosesconnector/...` beginnen |
| `Unknown action` in Tools | Plugin-Cache leeren, Plugin neu aktivieren |
| Kiosk leer | CSV-Import prüfen; KW/Datum passen? `resource_booking_intervals` vorhanden? |
| `MOSES_ROOMS null` | Einstellungen speichern oder `cli/pdo_install.php` erneut |
| Symlink-Rechte | `sudo bash scripts/install-studip-plugin.sh` |
| Git `dubious ownership` unter `/var/www/studip-test` | Einmal: `sudo bash deploy/setup_studip_test_dev_access.sh` |

## 9. Entwickler-Zugriff auf `/var/www/studip-test` (Git)

Stud.IP liegt typischerweise unter `www-data`. Ohne Anpassung meldet Git nach `gh auth login`:

```text
fatal: detected dubious ownership in repository at '/var/www/studip-test'
```

**Einmal pro Test-VM** (idempotent):

```bash
cd /pfad/zu/Demeda-Connector
sudo bash deploy/setup_studip_test_dev_access.sh
```

Das Skript:

- setzt Besitzer auf `IhrBenutzer:www-data` mit Gruppen-Schreibrechten
- trägt `safe.directory` in der globalen Git-Konfiguration ein
- fügt den Benutzer der Gruppe `www-data` hinzu (ggf. neu anmelden)

## 10. Deinstallation

```bash
cd "$STUDIP_PATH"
php cli/studip plugin:deactivate "Moses-Connector"
sudo rm -f public/plugins_packages/UOL/MosesConnector
```

Tabellen `moses_*` und Plugin-Config bleiben in der DB (manuelles Löschen optional).
