#!/usr/bin/env php
<?php
/**
 * Moses-Stundenplan → Digicampus Singledates (ohne Stud.IP-Plugin).
 *
 * Beispiel:
 *   MOSES_API_URL=https://moses.example/api MOSES_API_TOKEN=secret \
 *   DIGICAMPUS_API_URL=https://dc-dev-02.rz.uni-augsburg.de/api.php \
 *   DIGICAMPUS_PRIVATE_TOKEN=… \
 *   php cli/moses_digicampus_sync.php --semester-eid=SEMESTER_UUID
 *
 * Dry-Run:
 *   php cli/moses_digicampus_sync.php --semester-eid=… --dry-run
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/Bridge/cli_bootstrap.php';

use MosesConnector\Bridge\ModuleCourseMap;
use MosesConnector\Bridge\DigicampusSyncMap;
use MosesConnector\Bridge\MosesDigicampusSync;
use MosesConnector\Bridge\MosesHttpClient;
use MosesConnector\Bridge\MosesLocalEidMap;
use MosesConnector\DigicampusAPI;

$options = getopt('', [
    'semester-eid:',
    'dry-run',
    'prune',
    'moses-id:',
    'course-map:',
    'module-map:',
    'module-number:',
    'eid-csv:',
    'veranstaltung-prefix:',
    'default-course-id:',
    'map-db:',
    'api-url:',
    'api-token:',
    'dc-url:',
    'dc-token:',
    'help',
]);

if (isset($options['help'])) {
    print_usage();
    exit(0);
}

$semester_eid = $options['semester-eid'] ?? getenv('MOSES_SEMESTER_EID') ?: '';
if ($semester_eid === '') {
    fwrite(STDERR, "Fehler: --semester-eid oder MOSES_SEMESTER_EID erforderlich.\n\n");
    print_usage();
    exit(1);
}

$moses_url   = $options['api-url'] ?? getenv('MOSES_API_URL') ?: '';
$moses_token = $options['api-token'] ?? getenv('MOSES_API_TOKEN') ?: '';
$dc_url      = $options['dc-url'] ?? getenv('DIGICAMPUS_API_URL') ?: 'https://dc-dev-02.rz.uni-augsburg.de/api.php';
$dc_token    = $options['dc-token'] ?? getenv('DIGICAMPUS_PRIVATE_TOKEN') ?: '';

if ($moses_url === '' || $moses_token === '') {
    fwrite(STDERR, "Fehler: MOSES_API_URL und MOSES_API_TOKEN setzen.\n");
    exit(1);
}

if ($dc_token === '' && !isset($options['dry-run'])) {
    fwrite(STDERR, "Fehler: DIGICAMPUS_PRIVATE_TOKEN setzen (oder --dry-run).\n");
    exit(1);
}

$dry_run = array_key_exists('dry-run', $options);
$prune   = array_key_exists('prune', $options);

$moses_ids = [];
if (!empty($options['moses-id'])) {
    $moses_ids = array_map('intval', explode(',', (string) $options['moses-id']));
}

$course_overrides = [];
if (!empty($options['course-map'])) {
    $map_file = (string) $options['course-map'];
    if (!is_readable($map_file)) {
        fwrite(STDERR, "Fehler: course-map nicht lesbar: {$map_file}\n");
        exit(1);
    }
    $decoded = json_decode((string) file_get_contents($map_file), true);
    if (!is_array($decoded)) {
        fwrite(STDERR, "Fehler: course-map muss JSON-Objekt sein.\n");
        exit(1);
    }
    foreach ($decoded as $key => $value) {
        $course_overrides[(string) $key] = (string) $value;
    }
}

$module_map = null;
if (!empty($options['module-map'])) {
    $module_map = ModuleCourseMap::fromJsonFile((string) $options['module-map']);
} elseif (getenv('MOSES_MODULE_MAP') && is_readable((string) getenv('MOSES_MODULE_MAP'))) {
    $module_map = ModuleCourseMap::fromJsonFile((string) getenv('MOSES_MODULE_MAP'));
}

$module_numbers = [];
if (!empty($options['module-number'])) {
    $module_numbers = array_map('trim', explode(',', (string) $options['module-number']));
}

$eid_csv = $options['eid-csv']
    ?? getenv('MOSES_EID_CSV')
    ?: '';

$veranstaltung_prefix = $options['veranstaltung-prefix']
    ?? getenv('MOSES_VERANSTALTUNG_PREFIX')
    ?: '';
$default_course_id = $options['default-course-id']
    ?? getenv('DIGICAMPUS_COURSE_ID')
    ?: null;

if (!empty($options['map-db'])) {
    putenv('MOSES_DC_MAP_DB=' . $options['map-db']);
}

try {
    $map = DigicampusSyncMap::open();
    $moses = MosesHttpClient::create($moses_url, $moses_token);

    $local_eid_map = null;
    if ($eid_csv !== '') {
        if (!is_readable($eid_csv)) {
            fwrite(STDERR, "Fehler: eid-csv nicht lesbar: {$eid_csv}\n");
            exit(1);
        }
        $local_eid_map = MosesLocalEidMap::fromCsvFile($eid_csv, $moses);
    }

    $digicampus = DigicampusAPI::create($dc_url, $dc_token ?: 'dry-run-token');

    $sync = new MosesDigicampusSync(
        $moses,
        $digicampus,
        $map,
        $course_overrides,
        $moses_ids,
        $veranstaltung_prefix,
        $default_course_id,
        $module_map,
        $module_numbers,
        $local_eid_map
    );
    $result = $sync->sync($semester_eid, $dry_run, $prune);
} catch (Throwable $e) {
    fwrite(STDERR, 'Fehler: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

echo "Moses → Digicampus Singledate-Sync\n";
echo "==================================\n";
echo 'Semester-EID:    ' . $semester_eid . PHP_EOL;
echo 'Mapping-DB:      ' . $map->getPath() . PHP_EOL;
echo 'Digicampus-API:  ' . $dc_url . PHP_EOL;
echo 'Modus:           ' . ($dry_run ? 'Dry-Run' : 'Live') . PHP_EOL;
if ($module_map) {
    echo 'Module-Map:      ' . implode(', ', $module_map->keys()) . PHP_EOL;
}
if ($module_numbers) {
    echo 'Modul-Filter:    ' . implode(', ', $module_numbers) . PHP_EOL;
}
if ($local_eid_map) {
    echo 'EID-CSV (lokal): ' . $eid_csv
        . ' (' . $local_eid_map->moduleCount() . ' Module)' . PHP_EOL;
}
if ($veranstaltung_prefix !== '') {
    echo 'LV-Prefix:       ' . $veranstaltung_prefix . PHP_EOL;
}
if ($default_course_id) {
    echo 'Ziel-Kurs:       ' . $default_course_id . PHP_EOL;
}
echo PHP_EOL;
echo "Neu angelegt:    {$result['created']}\n";
echo "Aktualisiert:    {$result['updated']}\n";
echo "Unverändert:     {$result['unchanged']}\n";
echo "Übersprungen:    {$result['skipped']}\n";
echo "Entfernt:        {$result['pruned']}\n";

if ($result['errors']) {
    fwrite(STDERR, "\nFehler:\n- " . implode("\n- ", $result['errors']) . PHP_EOL);
    exit(1);
}

exit(0);

function print_usage(): void
{
    echo <<<TXT
Moses-Stundenplan in Digicampus-Singledates importieren.

Umgebungsvariablen:
  MOSES_API_URL, MOSES_API_TOKEN
  MOSES_API_AUTH_SCHEME   (Standard: Bearer)
  DIGICAMPUS_API_URL      (Standard: dc-dev-02 …/api.php)
  DIGICAMPUS_PRIVATE_TOKEN
  MOSES_SEMESTER_EID   (alternativ --semester-eid)
  MOSES_DC_MAP_DB      (JSON-Pfad, Standard: data/moses_digicampus_map.json)

Optionen:
  --semester-eid=ID    Stud.IP/Digicampus-Semester-EID für Moses semesterEid
  --dry-run            Nur simulieren, keine API-Schreibzugriffe
  --prune              Einträge löschen, die im Moses-Export fehlen
  --moses-id=1,2,3     Nur diese Moses-Buchungs-IDs synchronisieren
  --module-map=FILE    JSON: MED-0014 → Digicampus course_id (empfohlen Augsburg)
  --module-number=MED-0072,MED-0014   Nur diese Modulnummern synchronisieren
  --eid-csv=FILE       UNIA-Modul-CSV als lokale EID-Quelle (bis Moses-Import durch MathPlan)
  --course-map=FILE    JSON: veranstaltungEid → course_id Override
  --veranstaltung-prefix=WLK_4   Nur Moses-Einträge mit diesem Prefix
  --default-course-id=…          Digicampus-Kurs für Augsburg-LV-Keys (ohne Stud.IP-32hex-EID)
  --map-db=PATH        SQLite-Datei für ID-Mapping
  --api-url / --api-token / --dc-url / --dc-token
  --help

TXT;
}
