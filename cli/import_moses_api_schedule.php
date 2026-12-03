#!/usr/bin/env php
<?php
/**
 * Moses Live-Stundenplan (mplstundenplan) → lokale Stud.IP resource_bookings.
 *
 *   php cli/import_moses_api_schedule.php
 *   php cli/import_moses_api_schedule.php --semester-eid='WiSe 26/27' --replace-csv
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/Bridge/cli_bootstrap.php';

use MosesConnector\Bridge\MosesHttpClient;
use MosesConnector\MosesCsvScheduleImporter;
use MosesConnector\RoomDisplay\ScheduleConflictMailer;

$options = getopt('', ['semester-eid:', 'api-url:', 'api-token:', 'replace-csv', 'help']);

if (isset($options['help'])) {
    echo "Moses-API-Stundenplan in Stud.IP resource_bookings importieren.\n\n";
    echo "Env: MOSES_API_URL, MOSES_API_TOKEN, MOSES_SEMESTER_EID\n";
    echo "Optionen:\n";
    echo "  --semester-eid=…   z. B. 'WiSe 26/27'\n";
    echo "  --replace-csv      vorherige Moses-CSV-Importe ebenfalls löschen\n";
    exit(0);
}

$url = $options['api-url'] ?? getenv('MOSES_API_URL') ?: '';
$token = $options['api-token'] ?? getenv('MOSES_API_TOKEN') ?: '';
$semester_eid = $options['semester-eid'] ?? getenv('MOSES_SEMESTER_EID') ?: 'WiSe 26/27';
$replace_csv = isset($options['replace-csv']);

if ($url === '' || $token === '') {
    fwrite(STDERR, "MOSES_API_URL und MOSES_API_TOKEN setzen.\n");
    exit(1);
}

try {
    $client = MosesHttpClient::create($url, $token);
    echo "Moses-API: {$url}\n";
    echo "Semester:  {$semester_eid}\n";
    echo "Lade Stundenplan…\n";

    $items = $client->fetchSchedule($semester_eid);
    $importer = new MosesCsvScheduleImporter();
    $result = $importer->importApiItems($items, $semester_eid, $replace_csv);
} catch (Throwable $e) {
    fwrite(STDERR, 'Import fehlgeschlagen: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

echo "Quelle: {$result['source']}\n";
echo "Vorher gelöscht: {$result['deleted']}\n";
echo "Zeilen gelesen: {$result['rows']}\n";
echo "Importiert: {$result['imported']}\n";
echo "Übersprungen (Online/ohne Ort): {$result['skipped_online']}\n";
echo "Übersprungen (ohne Zeit): {$result['skipped_no_time']}\n";
echo "Übersprungen (Raum nicht gemappt): {$result['skipped_nomap']}\n";

if ($result['unmapped_examples']) {
    echo "Beispiele ungemappter Räume:\n";
    foreach ($result['unmapped_examples'] as $name) {
        echo "  - {$name}\n";
    }
}

$notice = notifyKioskScheduleConflicts(
    $importer,
    'Moses API Import: ' . $result['source'] . ' /%'
);
echo "Hinweis-Mails an Buchende: {$notice['mailed']}\n";
if ($notice['failed'] > 0) {
    echo "Hinweis-Mails fehlgeschlagen: {$notice['failed']}\n";
}

/**
 * @return array{mailed: int, failed: int}
 */
function notifyKioskScheduleConflicts(MosesCsvScheduleImporter $importer, string $pattern): array
{
    $logFile = dirname(__DIR__) . '/data/kiosk_schedule_notices.json';
    $known = [];
    if (is_file($logFile)) {
        $decoded = json_decode((string) file_get_contents($logFile), true);
        if (is_array($decoded)) {
            foreach ($decoded as $key) {
                $known[(string) $key] = true;
            }
        }
    }

    $pending = [];
    foreach ($importer->kioskScheduleOverlaps($pattern) as $conflict) {
        $fresh = [];
        foreach ($conflict['lectures'] as $lecture) {
            $key = $conflict['kiosk_id'] . '|' . $lecture['id'];
            if (!isset($known[$key])) {
                $fresh[] = $lecture;
            }
        }
        if ($fresh) {
            $conflict['lectures'] = $fresh;
            $pending[] = $conflict;
        }
    }

    if (!$pending) {
        return ['mailed' => 0, 'failed' => 0];
    }

    $studip = getenv('STUDIP_BASE_PATH') ?: '/var/www/studip-test';
    if (!is_file($studip . '/cli/studip_cli_env.inc.php')) {
        fwrite(STDERR, "Hinweis-Mails übersprungen, Stud.IP-CLI fehlt: {$studip}\n");

        return ['mailed' => 0, 'failed' => count($pending)];
    }

    $cwd = getcwd();
    chdir($studip . '/cli');
    require $studip . '/cli/studip_cli_env.inc.php';
    if ($cwd) {
        chdir($cwd);
    }

    $sent = (new ScheduleConflictMailer())->send($pending);
    if ($sent['sent_keys']) {
        foreach ($sent['sent_keys'] as $key) {
            $known[$key] = true;
        }
        file_put_contents(
            $logFile,
            json_encode(array_keys($known), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n"
        );
    }

    return ['mailed' => $sent['mailed'], 'failed' => $sent['failed']];
}
