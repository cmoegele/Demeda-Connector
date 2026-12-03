# Chat-Kontext MosesConnector

Kurzprotokoll für Folge-Chats: Was wurde geändert, warum, offene Punkte.

## Protokoll

### 2026-12-03 — Server-Update nach Projekt Raumbuchung

- GitHub (`main`, `cursor/kiosk-demo-seed`): keine neuen Commits. Einzige neue Connector-Änderung ist `room_display/belegung` vom 02.12., genutzt von `Veranstaltungs-Raumbuchung/lib/Moses.php`.
- `demeda-dev01:8010` leitet auf diese VM; das Plugin ist ein Symlink auf dieses Repo, der Code war also schon live.
- Plugin-Migrationen 18 und 19 nachgezogen (`php -d short_open_tag=On /var/www/studip-test/cli/studip plugin:migrate Moses-Connector`). Stand jetzt 19.
- Geprüft: Türschild 200, `belegung` liefert 171 Räume. Buchung bleibt aus.
- Offen: `.git/refs/remotes/origin` gehört root, deshalb aktualisiert `git fetch` die Remote-Referenz nicht. Lokale Änderungen seit Nov. sind nicht committet.

### 2026-12-02 — Belegung für die Lernorte-Tour

- Neue öffentliche Aktion `room_display/belegung`: belegte Zeiten öffentlicher Räume, nur ID, Name, Datum, von, bis. Keine Veranstaltungsnamen, keine Personen.
- Parameter `from`, `to` (höchstens 186 Tage), `rooms` (Komma-IDs, sonst alle öffentlichen Räume).
- Lernorte ersetzt damit die Excel-Liste, sobald dieses Plugin auf `:8010` liegt.
- Dateien: `controllers/room_display.php`, `lib/RoomDisplay/RoomScheduleService.php`

### 2026-11-05 — Buchung abschaltbar

- Option in den Moses-Einstellungen: „Raumbuchung am Türschild und im Browser anbieten“. Aus = kein Buchen, kein Stornieren, Plan bleibt.
- Auf dieser Instanz ist die Option aus (`MOSES_KIOSK_BOOKING_ENABLED=0`). Direkte Buchungsadresse zeigt einen Hinweis, keinen Login. Storno-Links aus schon versendeten Mails bleiben gültig.
- Dateien: `controllers/admin.php`, `views/admin/index.php`, `lib/RoomDisplay/RoomScheduleService.php`

### 2026-11-04 — Kalenderlink in der Bestätigungsmail

- Bestätigungsmail enthält den https-Link „Termin im Browser öffnen“ (dieselbe ICS-Adresse wie der QR-Code am Display), zusätzlich zum Anhang `buchung.ics` und zum Storno-Link.
- Datei: `lib/RoomDisplay/TemporaryBookingService.php`

### 2026-11-04 — Detailfenster 30 Sekunden

- Termin-Fenster am Display bleibt 30 Sekunden offen, damit der QR-Code mit dem Handy gescannt werden kann. Vorher wurden die 15 Sekunden aus dem Attribut als Millisekunden gelesen und auf 5 Sekunden begrenzt.
- Dateien: `assets/room_display.js`, `views/room_display/index.php`

### 2026-11-04 — Hinweis bei Stundenplan-Überschneidung, https-Links

- Nach dem Moses-API-Import: eine Mail, wenn ein neuer Stundenplan-Termin eine bestehende Kiosk-Buchung schneidet. Buchung bleibt. Dieselbe Überschneidung wird nicht erneut geschickt (`data/kiosk_schedule_notices.json`).
- Storno-Links in den Mails fest auf `https://demeda-dev01.med.uni-augsburg.de:8010/...`. Abweichende Basis nur per `MOSES_KIOSK_PUBLIC_URL` (muss https sein). Die RZ-Liste war schon https.
- Dateien: `MosesCsvScheduleImporter.php`, `cli/import_moses_api_schedule.php`, `ScheduleConflictMailer.php`, `TemporaryBookingService.php`

### 2026-11-04 — Buchungsmail und Art der Buchung

- Betreff: `Buchung {Gebäude} Raum {Name}, {Zweck}, {Datum} {Uhrzeit}`. Wort „temporär“ aus der Mail.
- HTML: „Stundenplanänderungen haben immer Vorrang.“ fett, 18px. Storno-Satz mit Link.
- Formular: Einzelperson oder Lerngruppe Pflicht; Haken „Zusätzliche Teilnehmer erwünscht“ und „Ungestört lernen“ optional. Steht im Plan hinter dem Zweck.
- Stundenplan-Import löscht Kiosk-Buchungen nicht und schickt keine Verdrängungsmail. Adresse liegt in der Buchung, Automatik fehlt.
- Dateien: `TemporaryBookingService.php`, `controllers/room_display.php`, `views/room_display/book.php`, `assets/room_display.css`

### 2026-11-04 — SMTP-Test: Anmeldung weiter abgelehnt

- `config_local.inc.php`: Port 587, `SMTP_SECURE=tls`, Weiterleitung auf `MAIL_SMTP_OPTIONS` korrekt (`start_tls=1`, `ssl=0`)
- Testversand an den Absender: Google `535 Username and Password not accepted`. Buchung bleibt gespeichert, Bestätigungsmail nicht

### 2026-11-04 — Buchung trotz Mailfehler, Tastatur im Browser

- Gmail lehnt das hinterlegte SMTP-Passwort ab (535). `SMTP_*` in `config_local.inc.php` wird jetzt auf `MAIL_HOST_NAME` / `MAIL_SMTP_OPTIONS` gelegt.
- Schlägt der Versand fehl, bleibt die Buchung gespeichert, Hinweis `booking_nomail`.
- Desktop-Browser (`hover` + feiner Zeiger): normale Tastatur, keine Bildschirmtastatur. Touch-Türschild behält die Bildschirmtastatur.
- Dateien: `assets/room_display_keyboard.js`, `TemporaryBookingService.php`, `controllers/room_display.php`, `views/room_display/index.php`, `/var/www/studip-test/config/config_local.inc.php`

### 2026-11-04 — Moses-API-Import WiSe 26/27 erneut

- `php cli/import_moses_api_schedule.php --semester-eid='WiSe 26/27' --replace-csv`
- Gelesen 12547, importiert 6433, gelöscht 6423, Online 1176, ungemappt 5249
- Gegenüber 14.10.: +10 Buchungen. Klinik-Treffpunkte weiter ohne Raum

### 2026-11-04 — RaumbelegungWiSe2627.csv nicht importiert

- Datei `/home/moegelch-test/Downloads/RaumbelegungWiSe2627.csv` nie eingespielt, 0 Buchungen mit diesem Dateinamen
- Ähnliche Excel `RaumbelegungWiSe26_27.xlsx` ebenfalls nicht. Aktueller Plan bleibt der Moses-API-Import vom 14.10.2026 (6423 Buchungen)

### 2026-11-04 — Buchungsmail mit ICS und Stornierungslink

- Bestätigung an die Kontakt-E-Mail, Anhang `buchung.ics`, unten Link zur Bestätigungsseite. Mail muss raus, sonst wird die Buchung nicht gespeichert.
- Absender: Config `MOSES_KIOSK_MAIL_FROM` (Migration 19), leer = Stud.IP-Absender. Kein eigenes Stud.IP-Konto nötig. Kopie weiter über `MOSES_KIOSK_CANCEL_EMAIL`.
- X in der Buchungsmaske zentriert im Kreis. Storno-Text in `book.php` und `cancel.php`.
- Dateien: `TemporaryBookingService.php`, `controllers/room_display.php`, `views/room_display/book.php`, `cancel.php`, `cancel_link.php`, `assets/room_display.css`

### 2026-11-04 — Statistik und Online-Buchung am Display

- Stud.IP-Buchung (normal, Reservierung, Sperre) erscheint am Türdisplay, Mo–Fr 8–21, Refresh ca. 60 s. Offene Raumanfrage erst nach Annahme.
- Keine Nutzungsstatistik eingebaut. Zählbar aus `resource_bookings`: Kiosk (`Kiosk temporäre Buchung`), Stud.IP-Buchung mit Benutzer, Moses über Import-Vermerk. Storno löscht die Zeile. Display-Aufrufe und echte Raumnutzung werden nicht erfasst.

### 2026-11-04 — Kiosk-Linkliste fürs RZ

- 171 Räume mit öffentlichem Belegungsplan
- Basis `https://demeda-dev01.med.uni-augsburg.de:8010/plugins.php/mosesconnector/room_display/index/{id}`
- Liste: `docs/kiosk-links-rz.txt`

### 2026-11-04 — Kiosk: Stornierung per E-Mail, Maske ohne Timer

- Buchung und Stornierung bleiben offen, bis Zurück gewählt wird
- E-Mail Pflicht, Handynummer freiwillig
- Stornieren nur für temporäre Kiosk-Buchungen, E-Mail muss zur Buchung passen; Mail an diese Adresse, Buchung erst danach weg
- Optionale Kopie: Config `MOSES_KIOSK_CANCEL_EMAIL` (Migration 18)
- Dateien: `views/room_display/book.php`, `views/room_display/cancel.php`, `views/room_display/index.php`, `controllers/room_display.php`, `lib/RoomDisplay/TemporaryBookingService.php`, `lib/RoomDisplay/KioskBookingWriter.php`, `assets/room_display.js`, `assets/room_display.css`

### 2026-11-04 — Kiosk: Desktop-Schrift, Handy-Hochformat

- Desktop: Raumname mittig, Termintext größer (ca. 16 px), Uhrzeit bleibt im kurzen Block sichtbar
- Hochformat: Uhr weg, Logo links, BUCHEN als umrandeter Button daneben, Wochentage Mo–Fr
- Querformat unverändert
- Dateien: `views/room_display/index.php`, `assets/room_display.css`, `assets/room_display.js`, `lib/RoomDisplay/RoomScheduleService.php`

### 2026-11-04 — Buchung: Tastatur je nach Gerät

- Handy (iPhone, Android Mobile, kleiner Touchscreen): keine Bildschirmtastatur der Seite, normale Handytastatur
- Türschild/PC: Systemtastatur aus (`readonly`, `inputmode=none`), Tastatur der Seite bleibt
- Datei: `assets/room_display_keyboard.js`

### 2026-11-04 — Kiosk: Pastell, läuft, kurze Termine

- Termine wieder pastell, Farbton stabil nach dem Kürzel in eckigen Klammern
- Laufender Termin mit Rand und dem Hinweis „läuft“
- Im Block nur noch eine kurze Titelzeile und die Uhrzeit; Details bleiben im Klick
- Dateien: `assets/room_display.css`, `assets/room_display.js`, `lib/RoomDisplay/RoomScheduleService.php`, `views/room_display/index.php`

### 2026-11-04 — Importfelder für eine Belegungsliste

- CSV mit Semikolon, Pflichtspalten: Buchung ID, Veranstaltungsname, Raumname, ISO Beginn, ISO Ende
- Zeiten Europe/Berlin, z. B. 2026-10-05T08:15. Raumname muss zum Stud.IP-Raum passen. Online/ohne Ort wird übersprungen.
- Die Excel-Datei bleibt draußen.

### 2026-11-04 — Kiosk: BUCHEN, Handy-Querformat

- Button heißt **BUCHEN**, Tooltip „Stundenplanänderungen haben immer Vorrang“ (`views/room_display/index.php`, `book.php`)
- Woche im Querformat unter 500px Höhe auf den Bildschirm gerechnet (`assets/room_display.css`, `room_display.js`)
- Excel `RaumbelegungWiSe26_27.xlsx` nicht importiert: nur Ort/Raum/Beginn/Ende, keine Veranstaltungsnamen, viele Zeilen ohne Raum

### 2026-10-21 — 10"-Displays, Orientierung Preise

- PoE ohne Akku: ALLNET PrimeOne-100 ca. 349 € brutto; ProDVX APPC-10 ca. 450–660 € netto; Qbic/IAdea eher 700–1.210 € netto
- Signage mit Player: iiyama TW1023ASC-B3P ca. 285 € brutto, Philips 10BDL5051T ca. 371 € brutto. Beide PoE+.
- Nur zur eigenen Orientierung, nicht in die RZ-Folien.

### 2026-10-21 — Empfehlung reine Raumbelegung

- Für den Start: bestehender Kiosk auf dem Stud.IP-Test. Nicht weil flexibler, sondern weil die Anzeige schon steht.
- DemedaSync als Anzeigequelle erst, wenn die Schilder von Stud.IP losgelöst werden sollen.
- Beides nicht in die RZ-Folien. Persönliche Überlegung.

### 2026-10-21 — Kiosk ohne Stud.IP, andere Bildschirme

- Kiosk ist eine feste HTTPS-Seite pro Raum. DemedaSync könnte sie direkt aus Moses ausliefern. Pilot bleibt beim med-internen Stud.IP-Test, weil Ansicht und Raumbuchungen dort schon stehen.
- Gerät braucht nur Browser plus Kiosk-Sperre. Neben Android-Tablets: PoE-Raumdisplay ohne Akku, Signage mit eingebautem Player. E-Paper taugt nicht für das Wochenraster.

### 2026-10-21 — Grafik: Test, ohne JSON-API

- Mitte: „Stud.IP med-intern (Test)“, Zeile nur noch „Kiosk hier ergänzt“
- Bild in Folie 7 „Datenfluss im Pilot“ der bestehenden PPTX ersetzt

### 2026-10-21 — Wem gehört das Plugin?

- Ganzes Plugin: nicht allein von uns, Basis Uni Oldenburg
- Kiosk-Anzeige und Belegungsimport: hier entwickelt

### 2026-10-21 — Formulierung Oldenburger Plugin

- Sagbar: Moses-Connector der Uni Oldenburg, Kiosk-Anzeige hier ergänzt
- Nicht sagbar: unverändert das Oldenburger Plugin, der Kiosk gehöre dazu

### 2026-10-21 — Stud.IP hat keinen Kioskmodus

- Kern hat Ressourcen und Raumbuchungen in der normalen Oberfläche
- Vollbild-Raumplan ohne Menü, fest an einem Raum, ist das Plugin (Optik angelehnt an Oldenburger Raumaushang)

### 2026-10-21 — Präsentation: nur ein Datenweg

- Course API (OpenAPI 0.3, `api.php`) ist die **alte REST-API**, nicht `jsonapi.php`. Für die Türschilder nicht nötig.
- Folien 3, 4, 6 und die Datenfluss-Grafik nennen nur noch Moses → med-internes Stud.IP → Kiosk.

### 2026-10-21 — Grafik: Plugin-Herkunft

- Kiosk ist **kein** Stud.IP-JSON-API und kein Kern-Plugin
- Basis: Moses-Connector Uni Oldenburg (UOL); Kiosk und Raumbuchungs-Import hier ergänzt
- Grafik Folie 7 und `docs/assets/datenfluss-pilot-tuerschilder.png` entsprechend ergänzt

### 2026-10-21 — Stud.IP-API: nur Course API v0.3, Singledates

- Digicampus Course API OpenAPI **0.3**, Basis `…/api.php`, Auth `PRIVATE-TOKEN`
- Genutzt: GET/POST `/uaux/course/{id}/singledates`, PUT/DELETE `…/singledates/{singledate_id}`
- Kiosk/Import schreibt **direkt** `resource_bookings` (keine Stud.IP-JSON-API). Plugin `studipMinVersion=5.0`

### 2026-10-21 — Datenfluss-Folie fürs RZ

- **Bestehende PPTX nicht neu generiert** (manuell überarbeitet, Pilot-Fokus)
- **Neu:** Folie 7 „Datenfluss im Pilot“ plus `docs/assets/datenfluss-pilot-tuerschilder.png`
- **Inhalt:** Moses-API → Stud.IP med-intern (Import, Raumbuchung, Raum-Link) → Türschild-Kiosk; Footer Uni-Netz / HTTPS / nicht öffentlich
- **Nicht** die Django/Celery-VM aus dem anderen DEMEDA-Sync-Bild

### 2026-10-20 — Präsentation: Formulierungen entschlackt

- **Ziel:** weniger „KI-Ton“ (Gedankenstriche, Floskeln wie „tragfähig“, „nachvollziehbar machen“)
- **Umgesetzt:** kurze Sätze, wir-Form, konkrete Fragen; Agenda/Titel gekürzt
- **Dateien:** `docs/build_betriebsmodelle_pptx.py`, `…betriebsmodelle.{pptx,html}`

### 2026-10-15 — Präsentation nach Vorbesprechung umgebaut

- **Ton:** früher Einstieg; „vorgesehen“ statt originär; Demeda-Vorarbeit; keine Leitstelle/Vorgaben
- **Inhalt:** Hausaufgaben, Kiosk erklärt, Datenanbindung→Raumplan, Demo-Screenshot, Temporärbuchung nur Ausblick
- **Hardware:** iPad/Android nur Text, gleiche Gestaltung (keine Ampelfarben)
- **Leitfragen:** Netz, Apple/Android, Hardwarebetreuung, Wartungsvertrag, Pilot
- **Ziel:** RZ oder Medientechnik bereit für Hardware
- **Dateien:** `docs/build_betriebsmodelle_pptx.py`, `…betriebsmodelle.{pptx,html}`, `docs/assets/demo-raumplan-kiosk.png`

### 2026-10-14 — Moses-API-Import WiSe 26/27 → Stud.IP

- **Token neu:** Live-API jetzt mit Rechten; `mplstundenplan` **12532** Einträge (`WiSe 26/27`)
- **Neu:** `cli/import_moses_api_schedule.php` + `importApiItems()`; Raum bevorzugt `raumgruppeNames` (z. B. großer Hörsaal LGB)
- **Import:** **6423** Buchungen; 1172 Online; 5246 ungemappt (Klinik-Treffpunkte o. ä.)
- **großer Hörsaal KW42:** 12 Termine (u. a. BuE, BPS, DUT Patho/Labor, SIN2) — passt zu Moses-UI
- **Hinweis:** CSV `raumNames` waren oft HS1/HS2, Display-Raum = Raumgruppe

### 2026-10-08 — Präsentation: Technik + 3 Flussdiagramme

- **Ziel:** einfach bleiben, aber technische Tiefe; 3 Flüsse eingebaut
- **Neu Folien:** Datenfluss Belegung→Display; Zwei Integrationspfade (Digicampus vs Kiosk); Pilot Netz-/Gerätefluss
- **Geschärft:** Funktionskarten, Betriebsschichten (resource_bookings, Course API), Agenda 8 Punkte
- **Dateien:** `docs/build_betriebsmodelle_pptx.py`, `docs/praesentation-tuerdisplays-betriebsmodelle.{pptx,html}`

### 2026-10-01 — RZ-Liste für Tobias (versandfertig)

- **Datei:** `docs/digicampus-routen-fuer-RZ-Tobias.md` — komplette Routen/Attribute ohne interne Notizen
- Inhalt: Course API voll, Singledates/Cycledates/pgroups, MVV/cms/multiaccount, Kursfelder inkl. `anmeldung_verbindlich`

### 2026-09-30 — Digicampus-Routen für RZ-Freigabe (Live)

- **Abgleich:** MosesConnector + **Digicampus-LV-Anlegen** + RZ-Mails Aug/Sep 2026
- **Doku:** `docs/digicampus-routen-freigabe.md` — einmalige Gesamtliste (nicht nur OpenAPI-Singledates)
- **A)** komplette Course API v0.3 inkl. cycledates/pgroups; Felder `nummer`, `sichtbarkeit`, `anmeldung_verbindlich`, `max_teilnehmer`
- **B)** zusätzlich produktiv: `cms/courses`, `mvv/modulteil`, `mvv/lvgruppe`, `PUT …/lvgruppe/{id}/course/{cid}`, `multiaccount/…/dozent`
- **Prod-Bug:** POST/PUT singledates 405; **nicht nachfragen:** modulteil/lvgruppe-Suffix, institute/courses, admission-Routen
- **Spiegel:** `Dokumente/Digicampus-LV-Anlegen/docs/RZ_FREIGABE_KOMPLETT.md`

### 2026-09-25 — Fehlende Räume + WiSe-Termine nachgezogen

- **Räume neu:** Skills Lab 1–4 (Lehrgebäude), Praktikum Physiologie SIP (Sigmapark)
- **Mapping:** `VG3 VG3_*` → `VG3_*`, `SIP SIP_*` → `SIP_*`, `AKK LB*` → `LB*`
- **Re-Import:** `Moses-export-WiSe_2026.csv` → **3735** Buchungen, **0** ungemappt (584 Online)
- **Zeitraum:** 2026-07-21 … 2027-04-13; u. a. Skills Lab 4=86, VG3_0.049=168
- **Datei:** `lib/MosesCsvScheduleImporter.php`

### 2026-09-25 — WiSe 2026 Moses-CSV → studip-test importiert

- **Datei:** `/home/moegelch-test/Downloads/Moses-export-WiSe_2026.csv` (~3,4 MB, 3519 Zeilen)
- **Import:** `php cli/import_moses_csv_schedule.php …` → **3230** `resource_bookings` (Zeitraum 2026-09-28 … 2027-04-13)
- **Übersprungen:** 584 Online/ohne Ort; 374 ungemappt (v. a. Skills Lab, VG3, SIP — fehlen in Stud.IP)
- **Mapping-Fix:** AKK SR* → SR*, AKK SR3.x/MKx → SR3.x-MKx, LGB Hörsaal → Hörsaal; Mehrfachräume kommagetrennt
- **Demo-Räume:** SR1.2=71, SR1.3=74, Hörsaal 2 LGB=94 Termine
- **Nicht Digicampus** — nur lokales Stud.IP auf dieser VM

### 2026-09-25 — Klärung: CSV → lokales studip-test (nicht Digicampus/API)

- **Ziel:** Raumbelegung für Displays = `resource_bookings` auf `/var/www/studip-test`
- **Weg:** `cli/import_moses_csv_schedule.php` / `import_all_moses_csv_schedules.php` (nicht Digicampus-Bridge)
- **Vorhanden:** nur SoSe-2026-Exporte `~/Downloads/Moses-export-{2,6,10}.Sem.SoSe2026.csv` (Juni)
- **Fehlt:** Moses-Stundenplan-CSV für **WiSe 26/27** (Spalte u. a. `Buchung ID`)
- **Live-API:** weiterhin Token ok, aber 403 auf `mplstundenplan` — CSV ist der praktikable Weg

### 2026-09-25 — Moses Live-Token: Auth ok, Rechte fehlen

- **Host:** Live `https://moses.med.uni-augsburg.de/moses/api/v1/`
- **Ping:** `pong` (Token gültig)
- **403:** `semester`, `mplstundenplan`, `raum`, `gebaeude`, `mplmodul` — „not permitted“
- **Env:** `MOSES_SEMESTER_EID=WiSe 26/27` (Slash bricht unquotiertes `source`)
- **Nächster Schritt:** MathPlan/API-Rechte freischalten (`api_rechte.html` o. ä.), dann Sync erneut

### 2026-09-25 — Moses Live WS26/27 → Stud.IP: Sync blockiert

- **Ziel:** Live-Stundenplan/Raumbelegung WS 26/27 für Kiosk-/Display-Anzeigen
- **Ist:** `data/local.env` zeigt nur **Moses-Test** (`moses-unia-test.mathplan.de`), Semester `SS2025`
- **Probe:** `php cli/moses_api_probe.php` → **HTTP 401 Invalid API-token**
- **Kein Live-Host** in lokalen Configs hinterlegt; Digicampus-Ziel weiter `dc-dev-02`
- **Pfad für Displays:** Kiosk liest `resource_bookings` (CSV-Import oder Plugin-API-Import); Digicampus-Bridge schreibt `singledates` (nicht direkt Kiosk)
- **Offen vom Nutzer:** Live-`MOSES_API_URL` + gültiger Token, Semester-EID (z. B. `WS2026`), Zielsystem (studip-test vs. Digicampus)

### 2026-09-08 — Präsentation erweitert (mehr Detail + Grafiken)

- **Umfang:** 8 → **12 Folien** (GL will mehr Details)
- **Neu grafisch:** Funktionsumfang (4 Kacheln), Hardware-Vergleich detailliert, Modelle A/B/C als Karten, Pilot-Scope + Timeline, Entscheidungsbedarf (3 Felder)
- **Inhalt:** Demo-Räume SR1.2/SR1.3/01.003, Seed bis 30.09., Moses/Digicampus, Temporärbuchung; Modelle weiter **neutral** (Leitstelle offen, Android nicht an Abtlg. V fixiert)
- **Dateien:** `docs/build_betriebsmodelle_pptx.py`, `docs/praesentation-tuerdisplays-betriebsmodelle.{pptx,html}`

### 2026-08-18 — Grafikfarben MED, Logo-Fix, Modelle neutral

- **Farbe:** linker Block Fakultätsfarbe Medizin `#3C5697` / `#C5CCE0` statt Cyan
- **HTML-Logo:** Schutzraum-PNG zugeschnitten; `object-fit` + `align-self` gegen Stretch in Flex-Spalte
- **Modelle A/B/C:** Gerätepfad (iPad vs. Android) getrennt von Leitstelle; Android nicht an Abtlg. V gebunden
- **Dateien:** `docs/build_betriebsmodelle_pptx.py`, `docs/praesentation-tuerdisplays-betriebsmodelle.{pptx,html}`, `docs/assets/UNI-A-Logo-RGB_MED_*.png`

### 2026-08-18 — Betriebsmodelle als Architektur-Grafik (Folie 6)

- **Statt Tabelle:** Drei-Schichten-Diagramm (Fach · Netz/RZ · Endgeräte) wie CMS-Skizze; Verbindungslinien blau/orange
- **Legende:** Schichtfarben + Zeilen A/B/C (Endgerät-Leitstelle, PoE, Kosten); Modell C hervorgehoben
- **Dateien:** `docs/build_betriebsmodelle_pptx.py`, `docs/praesentation-tuerdisplays-betriebsmodelle.{pptx,html}`

### 2026-08-17 — Präsentation auf offiziellem Folienmaster (GL)

- **Quellen:** `docs/PPT Vorlage Folienmaster - Deutsch.potx`, `docs/Powerpoint Guidelines and How Tos.pdf`, `docs/UNI-A-Logo-RGB_MED_Schutzraum.png`
- **PPTX:** 8 Folien, 16:9, Layouts aus Master (Titelfolie festes Grafikelement, Agenda, Zwei Texte, plus minus, Ein Inhalt, Schlussfolie); Uni-Tabellenstil; Schrift Barlow
- **Regeln:** Satzspiegel/Platzhalter, keine Rundungen/Schatten, Designfarben Uni allgemein `#3C2673` / Accent4 `#DBBFDD`
- **Build:** `docs/build_betriebsmodelle_pptx.py` (POTX→PPTX, Inhalt befüllen)
- **HTML:** parallel an CD angepasst (`docs/assets/UNI-A-Logo-RGB_MED_*.png`)
- **Hinweis:** Fakultätsfarbe Medizin (`#3C5697`) ggf. in PowerPoint unter Entwurf → Varianten setzen

### 2026-08-17 — Präsentation auf öffentliches uniA-CD umgestellt

- **Brand-Portal** `brand-portal.uni-augsburg.de` ist login-geschützt (Corebook) — Folienmaster dort nicht abrufbar
- **Umsetzung** anhand öffentlichem Website-CD: Primärfarbe `#3c2673`, Logo `docs/assets/unia_logo.svg`, Schrift Archivo
- **Dateien:** `docs/praesentation-tuerdisplays-betriebsmodelle.{html,pptx}`, `docs/build_betriebsmodelle_pptx.py`, `docs/assets/unia_logo*.{svg,png}`
- **Offen:** Offiziellen PPTX-Folienmaster aus dem Brand-Portal exportieren und ggf. nachziehen

### 2026-08-12 — Präsentation Betriebsmodelle Türschilder (MED-CI)

- **HTML / PPTX:** `docs/praesentation-tuerdisplays-betriebsmodelle.{html,pptx}` (gekürzt: 7 Folien)
- **Adressaten:** „Medizinische Fakultät · RZ · Abtlg. V“ (weniger spezifisch)
- **Inhalt:** Ausgangslage, iPad/Android (Akku/PoE), Schichten, Modelle A/B/C, Beschluss Pilot 2–3 Geräte
- **Feedback Thomas:** Umfang kürzen + Adressatenkreis anpassen — umgesetzt

### 2026-07-31 — Kiosk UI: Temporär buchen / Datum / E-Mail-Tastatur

- **Header:** „Temporär buchen“ groß neben Uni-Logo; Hinweis *„Hinweis für ungestörtes Lernen hier Temporär buchen!“*; Datum links der Uhr, Uhr zur Mitte
- **Buchungsseite:** lange Erklärung entfernt; gleicher Header/Hinweis; Logo
- **Tastatur:** E-Mail-Layout um Zeile `y x c v b n m` ergänzt
- **Dateien:** `views/room_display/index.php`, `book.php`, `assets/room_display.css/.js`, `room_display_keyboard.js`, `controllers/room_display.php`

### 2026-07-31 — Kiosk-Demo bis Ende September

- **CLI:** `php cli/seed_kiosk_demo.php --until=2026-09-30` (auch `--weeks=N`, max. 52)
- **Räume:** SR1.2, SR1.3, 01.003 — ab aktueller Woche bis 2026-09-30
- **Dateien:** `cli/seed_kiosk_demo.php`, `lib/Seed/KioskDemoSeeder.php`

### 2026-07-14 — EID-Import temporär umgangen (lokale CSV)

- **Workaround:** `MosesLocalEidMap` + `--eid-csv=UNIA_PV_Modules_….csv` im Sync — keine Moses-Schreib-API nötig
- **Parallel:** `--veranstaltung-prefix` + `--default-course-id` wenn `mplPoModulList` am Termin leer
- **`moses_eid_import.php`:** erst nach MathPlan-Freigabe von `POST /import` nutzen

### 2026-07-14 — Moses EID-Import aus UNIA-CSV

- **Dateien:** `UNIA_PV_Modules_newSubmodule-zahra.csv`, `Moses-api-spec.json` (OpenAPI, nur GET)
- **CLI:** `cli/moses_eid_import.php` — CSV vs. `mplmodul`/`mplsubmodul`, Push-Import-XML
- **Test-Stand:** 215 EIDs bereits ok, **37 Updates** geplant, 4 ohne eindeutige Zuordnung
- **Schreiben:** `POST /import` liefert HTTP 500 — Import-Recht vermutlich nicht freigeschaltet (MathPlan)
- **Hinweis:** `MED-0014` steht nicht in der CSV; Prod-`moduleid` ≠ Test-DB-IDs (Matching über Name/Kurzname)

### 2026-07-14 — studip-test Git/Ownership bereinigt

- **Skript:** `deploy/setup_studip_test_dev_access.sh` — chown `USER:www-data`, Gruppenrechte, `git safe.directory`
- **Doku:** `docs/INSTALLATION.md` §9
- **Ziel:** kein `dubious ownership` mehr nach `gh auth login` auf `/var/www/studip-test`

### 2026-07-13 — Moses mplmodul EIDs (MathPlan-Stand Test)

- **API:** `GET /mplmodul` (204 Module, 1 Seite), `GET /mplmodul/eid/{eid}` (exakter String)
- **GdM-Beispiel:** `MED-0001_GdM1 ; MED-1001_GdM1` (Semikolon + Leerzeichen — wie mit Erika abgestimmt)
- **WLK Sem.4-relevant:** `MED-0072`, `MED-0072_WLK1.3`, `MED-0072_WLK1.4` — **MED-0014 fehlt** auf Test noch
- **Submodul:** `mplsubmodul` mit Parent `mplModul.eidFromImport`
- **CLI:** `cli/moses_module_probe.php --filter=MED-0072`
- **Parser:** `ModuleNumber::lookupKeys()` splittet `;` und leitet `MED-0072` aus `MED-0072_WLK1.4` ab

### 2026-07-13 — Modulnummer als Cross-System-ID (MED-0014 / MED-0072)

- **Digicampus:** `nummer` = `MED-0014; MED-0072` am Kurs `33b5a167…` (WLK Sem. 4)
- **Moses:** External-ID auf `mplmodul.eidFromImport` (z. B. `MED-0072` vorhanden, `MED-0014` auf Test noch nicht)
- **Bridge:** `--module-map` (JSON Modul→course_id), `MosesModuleResolver` (Termin + LV-Vorlage → Modulnummern)
- **Beispiel:** `docs/module-map-augsburg-ss2025.example.json`
- **Offen:** LV-Vorlagen haben oft leeres `mplPoModulList` — Modul-Verknüpfung in Moses nachpflegen oder ExternalID direkt am Termin

### 2026-07-13 — Fokus SS2025 + WLK Sem. 4 (Digicampus)

- **Moses SS2025:** ~5644 Termine als **JSON-Array** (keine Pagination) — Client angepasst
- **veranstaltungEid Augsburg:** z. B. `WLK_4_OL_…-SS2025`, nicht Stud.IP-32hex
- **Digicampus Testkurs:** `33b5a167739be35b8f06f6f6f64ff52d` (WLK Sem. 4), 73 Singledates, Semester `1455a7329c20e1189fe309822eff6c1a`
- **Mapping:** `--veranstaltung-prefix=WLK_4` + `--default-course-id=…` (76 Moses-Termine ≈ 73 DC-Termine)
- **Beispiel:** `docs/course-map-augsburg.example.json`, `data/local.env.example` auf SS2025

### 2026-07-13 — Moses Bearer-Auth + Live-Test Uni-Augsburg

- **Moses Test:** `Authorization: Bearer <Token>` (nicht nur Raw-Token); `lib/ApiAuth.php`
- **URL:** `https://moses-unia-test.mathplan.de/moses/api/v1/` — Semester-Export OK (11 Semester)
- **Stundenplan:** `semesterEid` z. B. `SS2024`, `SS2025` (`eidFromImport`); SS2024 aktuell **0** Einträge auf Test-Instanz
- **Digicampus:** Token + `PRIVATE-TOKEN`; Kurs-ID für singledates-Test nötig (`cli/digicampus_api_probe.php`)
- **Secrets:** nur lokal in `data/local.env` (Vorlage `data/local.env.example`), nicht committen

### 2026-07-13 — Moses→Digicampus Bridge (CLI, ohne Plugin)

- **Neu:** `DigicampusAPI.php`, `lib/Bridge/*` (HTTP-Client, SQLite-Mapping, Sync-Logik), `cli/moses_digicampus_sync.php`
- **Spec:** `docs/digicampus-openapi.json`; Mapping-DB standard `data/moses_digicampus_map.sqlite`
- **Flow:** Moses `mplstundenplan` → POST/PUT `singledates`; Hash-Vergleich verhindert unnötige Updates; optional `--prune`
- **Env:** `MOSES_API_*`, `DIGICAMPUS_API_URL`, `DIGICAMPUS_PRIVATE_TOKEN`, `MOSES_SEMESTER_EID`
- **Offen:** Live-Test mit echtem Token; pgroups-Sync später
- **Uni-Augsburg Test:** `MOSES_API_URL=https://moses-unia-test.mathplan.de/moses/api/v1/`; Probe: `cli/moses_api_probe.php`
- **Hinweis:** Token aus Chat lieferte 401 — Rechte unter `api_rechte.html` prüfen (`semester`, `mplstundenplan`)

### 2026-07-13 — Digicampus OpenAPI v0.3 ausgewertet

- **Spec:** `https://dc-dev-02.rz.uni-augsburg.de/course_api_info/openapi.json` (81 KB, 15 Endpunkte, Auth: Header `PRIVATE-TOKEN`)
- **Abgedeckt:** Kurse CRUD, `singledates`/`cycledates` CRUD, **Teilnehmergruppen** (`pgroups` + Termin-/Mitglieder-Zuordnung)
- **Nicht in API:** Kurs-Einschreibung (`/members` nur GET) → passt zu **IDM**; keine Raum-Ressourcen-API (`room` nur Textfeld)
- **Architektur:** Moses-Bridge per OpenAPI auf **Digicampus-Hauptserver**; **Kiosk/Tablet** weiter auf **2. Stud.IP-Server Med** (Plugin/CSV/`resource_bookings`)

### 2026-07-13 — Digicampus OpenAPI statt Plugin (Machbarkeit)

- **Kontext:** Augsburg nutzt Stud.IP als **Digicampus**; RZ stellt **Course API** (OAS 3.0, `api.php`, u. a. `/uaux/course/{course_id}/singledates`, `cycledates`) — Kollegen wollen **kein Plugin**.
- **Nachbildbar (Kern):** Moses `mplstundenplan` → **POST/PUT singledates** mit externer Mapping-Tabelle `moses_buchung_id → singledate_id`; Duplikat-Vermeidung wie im Plugin (`md5`-Logik) durch gespeicherte Digicampus-IDs + **PUT** bei Änderung (Dozent, Zeit, Raum).
- **Plugin heute:** legt **keine** neuen Kurse an (`veranstaltungEid` muss existieren); Termine, Statusgruppen, Raumbuchungen, zweiter Schritt **Anmeldungen** (`import_dates_sse`).
- **Offen in OpenAPI-Sicht:** Endpunkte für **Teilnehmer/Statusgruppen**, **Raumbuchungen**, **Kurs-Anlage** — Spec lokal/VPN beschaffen (`openapi.json` von `dc-dev-02…`).
- **Architektur-Vorschlag:** Standalone **Moses-Bridge** (CLI/Cron, PHP wie `lib/MosesAPI.php` + neuer `DigicampusAPI`-Client), kein Stud.IP-Plugin; Kiosk weiter über `resource_bookings` oder eigene Raum-API.

### 2026-06-17 — Kiosk: Tastatur E-Mail/Telefon + Großbuchstaben

- **Fix:** Eingabe per eigener Cursor-Position (kein Fokusverlust auf Touch)
- **Touch:** `pointerdown` statt nur `click`; `inputmode="none"`
- **Text:** Standard **GROSSBUCHSTABEN** (⇧/ABC umschalten); nach Leerzeichen wieder Groß
- **E-Mail:** Kleinbuchstaben; **Telefon:** Ziffern
- **Dateien:** `room_display_keyboard.js`, `room_display.css`

### 2026-06-17 — Kiosk: Mindestdauer 15 Minuten

- **Neu:** `MOSES_TEMP_BOOKING_MIN_MINUTES` (Standard 15), Migration `17`
- Buchungen ab **15 Min.** bis 8 Std. (Start/Ende weiter im 5-Min-Raster)
- **Dateien:** `TemporaryBookingService.php`, `book.php`, `room_display.php`, Migration `17`

### 2026-06-17 — Kiosk: Tastatur verdeckt Buttons nicht mehr

- **Fix:** Buchen/Zurück als fixe Leiste **über** der virtuellen Tastatur (`z-index`, `--mrd-vk-height`)
- **Tastatur:** Button „Fertig“, automatisches Scrollen zum aktiven Feld
- **Dateien:** `room_display_keyboard.js`, `room_display.css`

### 2026-06-17 — Kiosk: anonyme Buchung ohne Stud.IP-Login

- **Kein Login** mehr für Temporärbuchung (`MOSES_KIOSK_BOOKING_ENABLED`, Migration `16`)
- **Kein Stud.IP-Benutzer** in `booking_user_id` / `range_id` — Direkteinsatz wie Demo-Seed
- **Kontakt** ausschließlich aus Formular (E-Mail/Tel. → `internal_comment` + QR)
- **Titel** = eingegebener Zweck (z. B. „Übungsgruppe3“), nicht Personenname
- **Dateien:** `KioskBookingWriter.php`, `KioskBookingPolicy.php`, `TemporaryBookingService.php`, `room_display.php`, `book.php`, `index.php`

### 2026-06-17 — Kiosk: datenschutzfreundlich, Kontakt-QR, Modal 15s

- **Keine Personennamen** im Kiosk (weder Lehrende noch Buchungsnutzer im Raster/Modal)
- **Kontakt** temporärer Buchungen nur als **vCard-QR** (E-Mail/Telefon nicht im Klartext)
- **Modal:** 15 s Anzeige, bei Kontakt-QR 20 s; Countdown „Schließt in X Sek.“
- **Dateien:** `EventDetailBuilder.php`, `RoomScheduleService.php`, `TemporaryBookingService.php`, `index.php`, `room_display.js`, `room_display.css`

### 2026-06-17 — Kiosk: Buchung repariert, Kontakt, virtuelle Tastatur

- **Fix:** `range_id` = User-ID (Stud.IP NOT NULL) — Buchung schlug mit `range_id must not be null` fehl
- **Konflikt:** Meldung nennt belegenden Termin inkl. Uhrzeit (z. B. Lerngruppe/Veranstaltungstitel)
- **Formular:** Zweck + E-Mail oder Handynr. Pflicht; virtuelle Tastatur (`room_display_keyboard.js`)
- **Idle:** 20 s ohne Eingabe → Rückkehr zur Wochenübersicht
- **Raster:** Uhrzeit größer, fett, zentriert unter Titel
- **Dateien:** `TemporaryBookingService.php`, `book.php`, `room_display.php`, `room_display.css`, `room_display_keyboard.js`

### 2026-06-17 — Kiosk: Uhrzeit im Raster, Buchungsformular, Fehleranzeige

- **Raster:** Start–Ende unter dem Titel (`mrd-event-time`, z. B. `10:15–12:00`)
- **Buchung:** Datum + Stunden/Minuten-Dropdowns (5-Min-Schritte, touch-tauglich)
- **Fix:** Fehler als `?error=` auf Buchungsseite (Overlap etc. sichtbar); Redirect zur gebuchten KW
- **Hinweis:** Überlappung mit Demo-Terminen (z. B. 12:15–14:00) wird jetzt angezeigt

### 2026-06-17 — Kiosk: Temporärbuchung 1–8h + modulfarbene Termine

- **Buchung:** nur gleicher Tag, 1–8 Stunden, 5-Minuten-Raster (Server + Formular-JS)
- **UI:** größere Event-Titel, Pastell-Hintergründe nach MED-DEMO-Modul (`mrd-mod-1` … `12`)
- **Dateien:** `TemporaryBookingService.php`, `book.php`, `room_display.css/js`, `RoomScheduleService.php`, Migration `15_temp_booking_hours.php`

### 2026-06-17 — Kiosk-Demo: Studienbereiche + dichte Raumbelegung

- **Neu:** `cli/seed_kiosk_demo.php`, `lib/Seed/KioskDemoSeeder.php`
- **Studienbereiche:** 11 Knoten unter Humanmedizin (`sem_tree`)
- **Veranstaltungen:** 12× `MED-DEMO-*` für Einrichtung Humanmedizin, SoSe 2026
- **Kiosk:** 152 Buchungen in SR1.2, SR1.3, 01.003 (4 Wochen)
- **GUI:** Administration → Veranstaltungshierarchie; neue VA brauchen Studienbereich-Zuordnung

### 2026-06-17 — GitHub: cmoegele/Demeda-Connector veröffentlicht

- **Remote:** https://github.com/cmoegele/Demeda-Connector
- **Branch:** `main`, Initial-Commit gepusht
- **README/INSTALLATION:** Clone-URLs aktualisiert

### 2026-06-17 — GitHub-Vorbereitung: Demeda-Connector

- **Ziel:** Repo „Demeda-Connector“ mit README, Stud.IP-Setup, Git-Initialisierung
- **Neu:** `README.md`, `docs/INSTALLATION.md`, `docs/GITHUB.md`, `scripts/install-studip-plugin.sh`, `scripts/seed-demo-data.sh`, `.gitignore`
- **Sicherheit:** `pdo_install.php` verlangt `DB_STUDIP_PASSWORD` (kein Default-Passwort im Repo)
- **Hinweis:** Stud.IP-Pluginname bleibt `Moses-Connector` (API-Kompatibilität)

### 2026-06-17 — Klarstellung: 172.17.0.3 = Docker-Container, VM via proxy_pass

- **Docker-DNAT** zeigt Container-IP (172.17.x.x), nicht VM — nginx im Container → `192.168.122.35:80`
- **:8010 extern weiter REFUSED** auch mit Docker → Port-Whitelist, nicht socat/Docker-Unterschied
- **:8080** ist nativer python3, kein Docker — Diagnose-Skript angepasst

### 2026-06-17 — Docker-Proxy-Alternative (8080 ok, 8010 refused)

- **Hinweis Nutzer:** :80, :8000, :8080, :8151, :8502 (Docker) extern OK; :8010 (socat) nicht
- **Vermutung:** Externe Freigabe nur für registrierte Ports **oder** Docker-DNAT vs natives LISTEN
- **Neu:** `debian-docker-proxy-studip.sh`, `debian-diagnose-compare-ports.sh`, `docker-nginx-studip-proxy.conf`

### 2026-06-17 — Extern bestätigt: Uni-Firewall blockiert :8010 (REFUSED)

- **Vom Mac (10.37.28.209):** `137.250.225.190:8010` → Connection refused (~26ms)
- **Vom Host:** gleiche URL → HTTP 302 (Hairpin, kein externer Test)
- **Schluss:** Host korrekt; Campus-Firewall lehnt Nicht-Standard-Ports ab
- **Workaround:** `debian-setup-nginx-studip-80.sh` → `http://137.250.225.190/`

### 2026-06-17 — Host-Diagnose: alles lokal OK, externer Test offen

- **Host `demeda-test001`:** socat + iptables/nft für :8010 OK; lokal HTTP 302
- **Interfaces:** Uni `137.250.225.190` (enp0s31f6), LAN `192.168.88.149` (enp3s0)
- **Offen:** Externer Test von **fremdem Client** (nicht Host); bei TIMEOUT → Uni-Firewall oder nginx :80
- **LAN-Tester:** `http://192.168.88.149:8010/`

### 2026-06-17 — Extern :8010 blockiert: iptables-Diagnose + nginx-Fallback

- **Stand Host:** socat lauscht auf `0.0.0.0:8010`, lokal HTTP 302; extern weiterhin Fehler
- **Ursache wahrscheinlich:** ufw inaktiv, aber iptables/Docker oder zentrale Uni-Firewall
- **Neu:** `debian-open-firewall-8010.sh`, `debian-diagnose-external-8010.sh`, optional `debian-setup-nginx-studip-80.sh` (Port 80)
- **Setup:** `debian-setup-socat-8010.sh` ruft Firewall-Skript automatisch auf

### 2026-06-17 — Fix debian-setup-socat: apt/Docker-Trixie-Repo

- **Problem:** `debian-setup-socat-8010.sh` scheiterte an `apt-get update` (download.docker.com trixie ohne Release)
- **Fix:** `socat` zuerst ohne Update installieren; bei Bedarf Docker-/Trixie-Quellen kurz deaktivieren, danach wiederherstellen
- **Dateien:** `deploy/debian-setup-socat-8010.sh`, `docs/NETZWERK_ZUGRIFF.md`

### 2026-06-17 — Netzwerk: socat-Proxy für Port 8010 (ERR_CONNECTION_REFUSED)

- **Problem:** Extern `http://137.250.225.190:8010/` → `ERR_CONNECTION_REFUSED`; von VM aus antwortet :8010 mit HTTP 302
- **Ursache:** Auf Debian-Host fehlt vermutlich Listener/Firewall für 8010 (`ufw` fälschlich auf VM statt Host)
- **Neu:** `deploy/debian-setup-socat-8010.sh`, `deploy/debian-socat-8010.service` — lauscht auf `0.0.0.0:8010`, leitet zu VM
- **Doku:** `docs/NETZWERK_ZUGRIFF.md` (socat empfohlen, NAT als Alternative)
- **Auf Debian-Host ausführen:** `sudo bash debian-setup-socat-8010.sh` + `sudo ufw allow 8010/tcp`

### 2026-06-16 — Erklärung/Fix: Semester SoSe 2026 + kumulativer CSV-Import

- **Semester-Dropdown:** CSV-Import legt keine Stud.IP-Semester an → `cli/seed_sose_2026_semester.php` legt `SoSe 2026` in `semester_data` an
- **Veranstaltungs-Stundenplan ≠ Kiosk:** Stundenplan zeigt Stud.IP-`CourseDate`/Veranstaltungen; Kiosk liest `resource_bookings` (nur CSV-Raumbuchungen)
- **CSV-Import-Fix:** Jeder Import löscht nur noch Buchungen derselben Datei (nicht alle CSV-Importe); ID enthält Dateiname (keine Kollision zwischen Semester-CSVs)
- **Neu:** `cli/import_all_moses_csv_schedules.php` importiert alle `Moses-export-*.csv` kumulativ
- **Stand nach Import (2/6/10. Sem):** 18 Raumbuchungen, v. a. LGB + AKK; viele Zeilen sind Online/ohne Ort

### 2026-06-16 — Fix Einstellungen (MOSES_ROOMS null)

- **Fehler:** `in_array(): Argument #2 ($haystack) must be of type array, null given` in `views/admin/index.php`
- **Ursache:** Config-Keys `MOSES_ROOMS`, `MOSES_REQUESTABLE_ROOMS`, `MOSES_ORGANISATIONSEINHEITEN`, `MOSES_DEGREE_ID` fehlten in der DB
- **Fix:** Defaults im `AdminController` + fehlende Config-Einträge in `pdo_install.php` und DB ergänzt

### 2026-06-16 — Kiosk-Fixes (Heute/Jetzt-Linie, Modal, Schriften) + Basisgruppen-DB

- **Heute/Jetzt-Marker:** serverseitig in `views/room_display/index.php` + robuster JS-Update (Prozent-Position, minütlich)
- **Ursache leere Marker:** Zeitachse hatte 14 Stunden-Labels (bis 21:00), Raster nur 26 Slots (8–21) → Versatz; `RoomScheduleService` zeigt jetzt Labels bis 20:00
- **Modal:** Termin-Info schließt nach 15s automatisch (`data-modal-close-seconds="15"`)
- **Schriften größer:** KW, Wochentag/Datum, Uhrzeit-Achse
- **Basisgruppen-Fehler:** Tabellen `moses_basegroups`, `moses_basegroup_users`, `moses_base_groups`, `moses_base_group_relations` in DB + `pdo_install.php` ergänzt

### 2026-06-16 — Kiosk: Markierung für Heute + Jetzt-Linie

- **Neu im Grid:** aktueller Wochentag mit leichter Hintergrundfarbe (`mrd-day-column-today`, `mrd-grid-dayhead-today`)
- **Zeitmarker:** roter Punkt an der linken Zeitachse (`mrd-now-dot`)
- **Jetzt-Linie:** dünne rote Linie im aktuellen Kalendertag (`mrd-now-line`)
- **Technik:** Berechnung aus aktueller Uhrzeit + Slot-Raster im `room_display.js`, Aktualisierung minütlich

### 2026-06-16 — Fix: Tools-Seite + Kiosk-Events aus CSV sichtbar

- **Fehler behoben:** `Unknown action 'test_action'` in `ToolsController` (leere `test_action()` ergänzt)
- **CSV-Import-Fix:** `booking_type` auf `1` gesetzt (statt `0`)
- **Wichtig für Anzeige:** pro Buchung wird jetzt auch `resource_booking_intervals` befüllt
- **Ursache leeres Raster:** `RoomScheduleService` liest über Intervalle; ohne Intervalle erscheinen importierte Termine nicht
- **Verifikation:** `room_display/data/<raum>?week=2026-06-15` liefert jetzt `grid.events` für `SR1.3`

### 2026-06-16 — Admin-Upload für Moses-CSV im Tools-Bereich

- **Neu:** Menüpunkt `Moses-CSV importieren` in `ToolsController` inkl. Upload-Form (`views/tools/moses_csv_import.php`)
- **Backend:** neue Actions `moses_csv_import_action` und `execute_moses_csv_import_action`
- **Importer-Klasse:** `lib/MosesCsvScheduleImporter.php` kapselt CSV-Analyse + Import nach `resource_bookings`
- **CLI refaktoriert:** `cli/import_moses_csv_schedule.php` nutzt dieselbe Klasse (kein doppelter Parser mehr)
- **Smoke-Test:** Import erneut mit `/home/moegelch-test/Downloads/Moses-export-6.Sem.SoSe2026.csv` ausgeführt (8 importiert, 21 Online/ohne Ort übersprungen)

### 2026-06-11 — Manueller Moses-CSV-Import (6. Semester SoSe 2026)

- **Analyse CSV:** Trennzeichen `;`, 89 Spalten; für Kiosk relevant: `Buchung ID`, `Veranstaltungsname`, `Raumname`, `ISO Beginn`, `ISO Ende`
- **Unterschied Zeitspalten:** ISO-Felder sind maschinenlesbar (`YYYY-MM-DDTHH:MM:SS`), normale Felder sind lokalisierte Anzeigeformate (`DD.MM.YYYY, HH:MM`)
- **Neu:** `cli/import_moses_csv_schedule.php` (idempotenter Import in `resource_bookings`, vorherige CSV-Imports werden über Marker gelöscht)
- **Quelle:** `/home/moegelch-test/Downloads/Moses-export-6.Sem.SoSe2026.csv`
- **Ergebnis:** 29 Zeilen gelesen, 8 Raumbuchungen importiert, 21 Online/ohne Ort übersprungen, 0 ungemappt
- **Importierte Räume:** `01.020`, `02.002`, `02.004`, `02.023`, `02.027`, `03.013`, `SR1.2`, `SR1.3`

### 2026-06-11 — Logo vergrößert + Moses-Raumliste importiert

- **Logo:** Höhe an Uhrzeit/Headline gekoppelt (`--mrd-headline-height`, min. analoge Uhr)
- **Import:** `cli/import_moses_gebaeude_raum.php` + `MosesGebaeudeRaumParser` + `MosesGebaeudeRaumSqlImporter`
- **Quelle:** `/home/moegelch-test/Downloads/Moses_Gebaude_Raum.txt` (15 Gebäude, 168 Räume)
- **Ergebnis:** 14 Gebäude neu, 155 Räume neu, 13 bestehende Mappings (u. a. LGB)
- **Aufruf:** `php cli/import_moses_gebaeude_raum.php /pfad/Moses_Gebaude_Raum.txt`

### 2026-06-15 — Kiosk-Header Layout (Logo, KW, Zurück)

- **Logo:** kleiner, rechts neben Raumtitel; bevorzugt `uni-augsburg-logo-med-white.jpg/png` (ohne schwarzen Kasten)
- **Titel:** Gebäudename vor Raumnummer (z. B. „Lehrgebäude 01.001“)
- **KW:** abgekürzt als `KW25` in der linken obere Raster-Ecke (Position 3)
- **Oben rechts:** Schließen/Zurück-Button (History.back, sonst Stud.IP-Start)

### 2026-06-15 — CI Medizinische Fakultät (offizielles Logo + Schriften)

- **Logo:** `assets/uni-augsburg-logo-med.jpg` (UNI-A Medizinische Fakultät, Schutzraum)
- **Farben:** Campus Violett `#3C2673`, Sekundär `#8C358B`, Med `#3C5697`, Grau `#B3B3B3`
- **Schriften:** Bricolage Grotesque (Überschriften), Barlow (Fließtext) via Google Fonts

### 2026-06-15 — Kiosk: Uni-Augsburg-Branding, Detail-Modal, Kalender-QR

- **Branding:** Logo (`assets/uni-augsburg-logo.svg`, austauschbar), CI-Farben (#0b3b5f, #006561, #0087c1), zentrierte Überschrift, **Gebäudename** unter Raumnummer.
- **Detail-Modal:** Klick auf Terminblock → Lehrende, Lehreinheit, Studienmodule (wie Oldenburg).
- **Kalender-QR:** `.ics`-Download + QR-Code (`room_display/ics/{raum}/{termin}`).
- **Anwesenheit-QR:** Platzhalter „in Vorbereitung“.
- **Neu:** `EventDetailBuilder.php`, `IcsExporter.php`

### 2026-06-15 — Raumaushang-Kiosk (Grid wie Oldenburg)

- **Problem:** Kiosk war nur ungestylte Liste; CSS/JS wirkten nicht (`set_layout(null)` ohne `<link>`/`<script>`).
- **Neu:** Wochenraster Mo–Fr, 8–21 Uhr, Terminblöcke wie Raumaushang; Uhr analog+digital; laufender Termin orange.
- **Assets:** Direkt in `views/room_display/index.php` eingebunden.
- **Buchung:** `TemporaryBookingService` prüft Überschneidungen explizit — Moses-Termine werden nicht überschrieben (`force_booking=false`).
- **Config:** `MOSES_ROOM_DISPLAY_HINT` für Hinweistext unter Raumtitel.

### 2026-06-15 — Zugriff verweigert + Kiosk 500 behoben

- **Ursache Rechte:** `roles_plugins` war in der DB korrekt, aber **Cache** `StudipCachedArray/roles/plugin/34` enthielt noch `a:0:{}` (leer).
- **Fix:** Cache-Einträge für Plugin-/User-Rollen löschen; `pdo_install.php` macht das jetzt automatisch + `roles_user` für `nobody` + `roles_studipperms (7,'nobody')`.
- **Ursache Kiosk 500:** `RoomDisplayController` rief geschützte `addStylesheet()`/`addScript()` auf → jetzt `addAsset()`.
- **HTTP:** Testinstanz nur `http://studip-test.local` — `studip_deploy.sh` angepasst.
- **Kiosk-Test OK:** `http://studip-test.local/plugins.php/mosesconnector/room_display/index/70a5d451d2a4aefbb9649779001f4c6d` (Raum 01.001)

### 2026-06-11 — Plugin-Rechte (roles_plugins) nachgezogen

- **Problem:** „Zugriff verweigert“ trotz root — `roles_plugins` war leer (PDO-Register ohne Rollen).
- **Fix:** Alle Systemrollen inkl. **Nobody** für Plugin 34; `MosesConnector::Admin` root zugewiesen.
- **Migration:** `14_assign_plugin_roles.php`
- **URL:** `http://studip-test.local/plugins.php/mosesconnector/room_display/index/{RAUM_ID}` (http, nicht https)

### 2026-06-11 — Plugin-Installation Stud.IP (DB + Deploy-Skripte)

- **Problem:** `dispatch.php/plugin/...` → RoutingError; korrekt: `plugins.php/mosesconnector/...`
- **Erledigt:** `cli/pdo_install.php` (Plugin ID 34, Migrationen/Config, 16 öffentliche Räume)
- **Deploy:** `cli/studip_deploy.sh` (benötigt sudo für Symlink nach `/var/www/studip-test/public/plugins_packages/UOL/MosesConnector`)
- **Alternative:** ZIP `dist/MosesConnector-1.7.0.zip` über Admin → Plugins installieren

### 2026-06-11 — Raumdisplay (Phase 1+2) und temporäre Buchungen

- **Ziel:** Kiosk-HTML pro Raum (live), öffentliche Pläne aktivieren, Buchungen/Anfragen max. 7 Tage.
- **Neu:**
  - `lib/RoomDisplay/PublicPlanSetup.php`, `RoomScheduleService.php`, `TemporaryBookingService.php`
  - `controllers/room_display.php`, `views/room_display/*`, `assets/room_display.{css,js}`
  - `migrations/13_room_display.php`, `cli/enable_public_room_plans.php`
  - Tools: „Raumdisplays“, „Öffentliche Belegungspläne aktivieren“
- **Kiosk-URL:** `plugin.php/.../room_display/index/{RAUM_ID}`
- **Lokal:** 16 Räume öffentlich, RESOURCES_SHOW_PUBLIC_ROOM_PLANS=1

### 2026-06-11 — Raumdisplay/Kiosk: Stud.IP-Bestand analysiert

- **Ziel:** Wochenplan pro Raum als Live-HTML am Tablet; Buchung; Anwesenheit.
- **Stud.IP-Core:** Öffentlicher Belegungsplan (`booking_plan/{room_id}`), Raumanfragen/Buchungen mit Rechten, Teilnehmerzahl pro Termin (`ENABLE_NUMBER_OF_PARTICIPANTS`).
- **Lücken:** Kein Kiosk-Layout, kein Auto-Refresh, kein Auto-Zurück zur aktuellen Woche, keine Raum-Anwesenheit.
- **Nächster Schritt (optional):** Eigenes Plugin/View im MosesConnector für Raum-Terminal.

### 2026-06-11 — Moses-API-Raum-IDs den Stud.IP-Räumen zugeordnet

- **Ziel:** Moses-Raum-/Gebäude-IDs mit bestehenden Stud.IP-Ressourcen verknüpfen (`moses_import_mappings`).
- **Neu/geändert:**
  - `lib/ExternalIdMapping.php` — Wrapper um `MosesImport\ExternalIdMapping` oder PDO-Fallback
  - `lib/ResourceIdMapper.php` — Matching per eid, Name, Gebäude, normalisierte Raumnummern
  - `cli/sync_moses_resource_ids.php` — CLI-Sync (API oder `--json=…`)
  - `examples/lgb-moses-rooms.json` — Beispiel-Moses-IDs für LGB
  - `views/tools/sync_room_mappings.php`, `controllers/tools.php` — Admin-Tool „Moses-ID-Zuordnung“
- **Test:** `php cli/sync_moses_resource_ids.php --json=examples/lgb-moses-rooms.json` → 1 Gebäude + 16 Räume zugeordnet; Wiederholung überspringt bestehende Mappings.
- **Offen:** Echte Moses-API-Credentials in Stud.IP-Plugin konfigurieren und Live-Sync testen.

### 2026-06-11 — LGB-Beispielräume (Seed-Tool)

- **Ziel:** Exemplarische Räume für Lehrgebäude (LGB) aus Screenshots anlegbar machen.
- **Neu:** `lib/Seed/LgbRoomsSeeder.php`, `views/tools/seed_lgb_rooms.php`, Tool unter Moses-Schnittstelle → Tools → „LGB-Beispielräume“ (nur root).
- **Räume:** großer Hörsaal LGB, Hörsaal 3/4, 01.001–01.006 (Plätze/Klausurkapazitäten wie Screenshot).
- **Hinweis:** Auf Systemen mit bestehenden LGB-Räumen werden Duplikate übersprungen. Lokal keine konfigurierte Stud.IP-Instanz zum direkten Ausführen.

### 2026-06-11 — LGB-Räume in lokale Stud.IP-DB eingespielt

- **Ziel:** Fehlende LGB-Räume exemplarisch in Stud.IP (`studip` auf localhost) anlegen.
- **Ausführung:** `php cli/seed_lgb_rooms_sql.php` — Campus „Medizin Hauptcampus“, Gebäude „Lehrgebäude“, 16 Räume, `moses_import_mappings` für Moses-IDs.
- **Datei:** `cli/seed_lgb_rooms_sql.php` (wiederverwendbar, idempotent per Raumname).

### 2026-06-11 — Räume/Gebäude-Import über Moses-API

- **Ziel:** Stundenplan-Import per API ausbauen; Gebäude und Räume aus Moses in Stud.IP anlegen.
- **Geänderte/neue Dateien:**
  - `lib/MosesAPI.php` — `fetchBuildings()` (`gebaeude`), `fetchRooms()` (`raum`); `semesterEid` für Basisgruppen
  - `lib/Moses/Building.php`, `lib/Moses/Room.php` — API-Typen
  - `lib/ResourceImporter.php` — Import-Logik; nutzt `MosesImport\ImportService` falls in Stud.IP ≥6.2 vorhanden, sonst Fallback über `Building`/`Room`
  - `lib/Importer.php` — Schritte `buildings`, `rooms`; Raum-ID-Auflösung via `moses_import_mappings`
  - `views/admin/import.php`, `controllers/admin.php` — neue Import-Schritte und Meldungen
  - `views/admin/index.php`, `migrations/12_configure_location.php` — Config `MOSES_LOCATION_ID`
  - `plugin.manifest` — Version 1.6.0
- **Ablauf Import:** Gebäude → Räume → Basisgruppen → Termine (Räume werden `MOSES_ROOMS` ergänzt)
- **Voraussetzungen Moses-API:** Endpunkte `gebaeude` und `raum` mit paginierter JSON-Struktur analog Export (id, name, gebaeudeId, raumtypId, …)
- **Offen:** API-Endpunkte auf Moses-Seite gegen Test-Instanz prüfen; ggf. Feldnamen angleichen
