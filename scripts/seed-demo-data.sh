#!/usr/bin/env bash
# Optionale Demo-Daten für Testinstanz (Semester, Räume, CSV-Kiosk).
set -euo pipefail

REPO_ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "${REPO_ROOT}"

if [[ -z "${DB_STUDIP_PASSWORD:-}" ]]; then
    echo "Hinweis: DB_STUDIP_PASSWORD nicht gesetzt — PDO-Skripte nutzen ggf. lokale Defaults."
fi

echo "→ Semester SoSe 2026 …"
php cli/seed_sose_2026_semester.php

if [[ -n "${MOSES_GEBAUDE_RAUM_FILE:-}" && -f "${MOSES_GEBAUDE_RAUM_FILE}" ]]; then
    echo "→ Gebäude/Räume aus ${MOSES_GEBAUDE_RAUM_FILE} …"
    php cli/import_moses_gebaeude_raum.php "${MOSES_GEBAUDE_RAUM_FILE}"
else
    echo "→ Gebäude/Raum-Import übersprungen (MOSES_GEBAUDE_RAUM_FILE nicht gesetzt)"
fi

if compgen -G "Moses-export-*.csv" >/dev/null 2>&1 || compgen -G "examples/*.csv" >/dev/null 2>&1; then
    echo "→ Moses-CSV-Schedules …"
    php cli/import_all_moses_csv_schedules.php
else
    echo "→ CSV-Import übersprungen (keine Moses-export-*.csv im Projektroot)"
fi

echo "→ Kiosk-Demo (Studienbereiche, Veranstaltungen, Belegungen) …"
php cli/seed_kiosk_demo.php 4 || true

echo
echo "Fertig. Kiosk-Links: Tools → Raumdisplays in Stud.IP"
