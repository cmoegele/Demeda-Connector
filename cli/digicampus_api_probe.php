#!/usr/bin/env php
<?php
/**
 * Prüft Digicampus Course API (Token + optional Singledates eines Kurses).
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/Bridge/cli_bootstrap.php';

use MosesConnector\DigicampusAPI;

$options = getopt('', ['course-id:', 'dc-url:', 'dc-token:', 'help']);

if (isset($options['help'])) {
    echo "Digicampus API testen.\n\n";
    echo "Env: DIGICAMPUS_API_URL, DIGICAMPUS_PRIVATE_TOKEN\n";
    echo "Optional: --course-id=… für GET singledates\n";
    exit(0);
}

$url = $options['dc-url'] ?? getenv('DIGICAMPUS_API_URL') ?: 'https://dc-dev-02.rz.uni-augsburg.de/api.php';
$token = $options['dc-token'] ?? getenv('DIGICAMPUS_PRIVATE_TOKEN') ?: '';
$course_id = $options['course-id'] ?? getenv('DIGICAMPUS_COURSE_ID') ?: '';

if ($token === '') {
    fwrite(STDERR, "DIGICAMPUS_PRIVATE_TOKEN setzen.\n");
    exit(1);
}

if (!str_ends_with($url, '/api.php')) {
    $url = rtrim($url, '/') . '/api.php';
}

try {
    $api = DigicampusAPI::create($url, $token);
    echo "Digicampus API: {$url}\n";

    if ($course_id === '') {
        echo "Kein --course-id — nur Token-Konfiguration geprüft.\n";
        echo "Bitte course-id angeben, um singledates abzufragen.\n";
        exit(0);
    }

    $dates = $api->listSingleDates($course_id);
    echo "Kurs {$course_id}: " . count($dates) . " Singledates\n";
    foreach (array_slice($dates, 0, 5) as $date) {
        $id = $date['id'] ?? $date['singledate_id'] ?? '?';
        $start = $date['start_time'] ?? $date['date'] ?? '?';
        echo "  - {$id}  start={$start}\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Fehler: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
