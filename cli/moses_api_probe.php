#!/usr/bin/env php
<?php
/**
 * Prüft Moses-API-Zugang (Ping, Semester, optional Stundenplan).
 *
 *   MOSES_API_URL=https://moses-unia-test.mathplan.de/moses/api/v1/ \
 *   MOSES_API_TOKEN=… \
 *   php cli/moses_api_probe.php
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/Bridge/cli_bootstrap.php';

use MosesConnector\Bridge\MosesHttpClient;

$options = getopt('', ['semester-eid:', 'semester-id:', 'api-url:', 'api-token:', 'help']);

if (isset($options['help'])) {
    echo "Moses-API-Verbindung testen.\n\n";
    echo "Env: MOSES_API_URL, MOSES_API_TOKEN\n";
    echo "MOSES_API_URL sollte auf …/moses/api/v1/ enden.\n";
    echo "Auth: Bearer (Standard), Override via MOSES_API_AUTH_SCHEME\n";
    echo "\nsemester-eid: Moses semesterEid (z. B. SS2024 oder Stud.IP-UUID)\n";
    echo "semester-id:  alternative Moses semesterId (numerisch)\n";
    exit(0);
}

$url = $options['api-url'] ?? getenv('MOSES_API_URL') ?: '';
$token = $options['api-token'] ?? getenv('MOSES_API_TOKEN') ?: '';
$semester_eid = $options['semester-eid'] ?? getenv('MOSES_SEMESTER_EID') ?: '';
$semester_id = $options['semester-id'] ?? getenv('MOSES_SEMESTER_ID') ?: '';

if ($url === '' || $token === '') {
    fwrite(STDERR, "MOSES_API_URL und MOSES_API_TOKEN setzen.\n");
    exit(1);
}

try {
    $client = MosesHttpClient::create($url, $token);
    try {
        $pong = $client->ping();
        echo "Ping: {$pong}\n";
    } catch (Throwable $pingError) {
        echo 'Ping: fehlgeschlagen (' . $pingError->getMessage() . ") — fahre fort.\n";
    }
    echo "Moses-API: {$url}\n\n";

    $semesters = iterator_to_array($client->fetchSemesters(), false);
    echo 'Semester: ' . count($semesters) . " Einträge\n";

    foreach (array_slice($semesters, 0, 12) as $semester) {
        $id = $semester['id'] ?? '?';
        $name = $semester['name'] ?? $semester['bezeichnung'] ?? '?';
        $eid_import = $semester['eidFromImport'] ?? '';
        $eid = $semester['eid'] ?? $semester['semesterEid'] ?? '';
        echo "  #{$id}  {$name}";
        if ($eid_import !== '') {
            echo "  eidFromImport={$eid_import}";
        }
        if ($eid !== '') {
            echo "  eid={$eid}";
        }
        echo PHP_EOL;
    }

    if ($semester_eid !== '' || $semester_id !== '') {
        $count = 0;
        $sample = null;
        $source = $semester_eid !== ''
            ? $client->fetchSchedule($semester_eid)
            : $client->fetchScheduleBySemesterId($semester_id);

        foreach ($source as $item) {
            $count += 1;
            if ($sample === null) {
                $sample = $item;
            }
        }

        $label = $semester_eid !== '' ? "semesterEid={$semester_eid}" : "semesterId={$semester_id}";
        echo "\nmplstundenplan ({$label}): {$count} Einträge\n";
        if ($sample) {
            echo 'Beispiel: id=' . ($sample['id'] ?? '?')
                . ' lv=' . ($sample['lvnummer'] ?? '?')
                . ' veranstaltungEid=' . ($sample['veranstaltungEid'] ?? '?')
                . PHP_EOL;
        }
    } else {
        echo "\nTipp: --semester-eid=SS2024 oder --semester-id=5 für Stundenplan-Test.\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Fehler: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
