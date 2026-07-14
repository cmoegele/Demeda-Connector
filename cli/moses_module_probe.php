#!/usr/bin/env php
<?php
/**
 * Listet Moses-Module (mplmodul) mit eidFromImport — Prüfung der External-IDs.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/Bridge/cli_bootstrap.php';

use MosesConnector\Bridge\MosesHttpClient;
use MosesConnector\Bridge\ModuleNumber;

$options = getopt('', ['filter:', 'api-url:', 'api-token:', 'help']);

if (isset($options['help'])) {
    echo "Moses mplmodul auflisten.\n\n";
    echo "--filter=MED-0072   Teilstring in eid/name (optional)\n";
    exit(0);
}

$url = $options['api-url'] ?? getenv('MOSES_API_URL') ?: '';
$token = $options['api-token'] ?? getenv('MOSES_API_TOKEN') ?: '';
$filter = $options['filter'] ?? '';

if ($url === '' || $token === '') {
    fwrite(STDERR, "MOSES_API_URL und MOSES_API_TOKEN setzen.\n");
    exit(1);
}

$client = MosesHttpClient::create($url, $token);
$payload = $client->fetchModulPage(1, 500);
$rows = $payload['data'] ?? [];
if (!is_array($rows)) {
    fwrite(STDERR, "Keine Modul-Daten.\n");
    exit(1);
}

echo 'Moses mplmodul: ' . count($rows) . " Einträge\n\n";

foreach ($rows as $row) {
    $eid = (string) ($row['eidFromImport'] ?? '');
    $name = (string) ($row['name'] ?? '');
    if ($filter !== '' && stripos($eid . $name, $filter) === false) {
        continue;
    }

    $keys = $eid !== '' ? ModuleNumber::lookupKeys($eid) : [];
    echo sprintf(
        "#%-4s  %-45s  %s\n",
        (string) ($row['id'] ?? '?'),
        $eid,
        $name
    );
    if (count($keys) > 1) {
        echo '      Keys: ' . implode(', ', $keys) . PHP_EOL;
    }
}
