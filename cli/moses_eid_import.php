#!/usr/bin/env php
<?php
/**
 * Überträgt fehlende/abweichende Modul-EIDs aus UNIA-CSV nach Moses (Push-Import).
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/Bridge/cli_bootstrap.php';

use MosesConnector\Bridge\MosesEidCsv;
use MosesConnector\Bridge\MosesEidImportPlanner;
use MosesConnector\Bridge\MosesHttpClient;
use MosesConnector\Bridge\MosesPushImportBuilder;

$options = getopt('', [
    'csv:',
    'api-url:',
    'api-token:',
    'dry-run',
    'execute',
    'trust-csv-ids',
    'limit:',
    'output:',
    'help',
]);

if (isset($options['help'])) {
    echo "Moses Modul-EIDs aus CSV per Push-Import setzen.\n\n";
    echo "  --csv=UNIA_PV_Modules_newSubmodule-zahra.csv\n";
    echo "  --dry-run              Plan anzeigen, kein Import (Standard)\n";
    echo "  --execute              POST /import mit execute=\"true\"\n";
    echo "  --trust-csv-ids        moduleid/submoduleid aus CSV als Moses-DB-ID nutzen\n";
    echo "  --limit=5              Max. Anzahl Updates senden\n";
    echo "  --output=import.xml    XML speichern\n";
    exit(0);
}

$csv = $options['csv'] ?? 'UNIA_PV_Modules_newSubmodule-zahra.csv';
$dry_run = !isset($options['execute']);
$limit = isset($options['limit']) ? max(1, (int) $options['limit']) : null;
$output = $options['output'] ?? null;
$trust_csv_ids = isset($options['trust-csv-ids']);

$url = $options['api-url'] ?? getenv('MOSES_API_URL') ?: '';
$token = $options['api-token'] ?? getenv('MOSES_API_TOKEN') ?: '';

if ($url === '' || $token === '') {
    fwrite(STDERR, "MOSES_API_URL und MOSES_API_TOKEN setzen.\n");
    exit(1);
}

if (!is_file($csv)) {
    fwrite(STDERR, "CSV nicht gefunden: {$csv}\n");
    exit(1);
}

$client = MosesHttpClient::create($url, $token);
$planner = new MosesEidImportPlanner();
$builder = new MosesPushImportBuilder();

echo "Lade Moses-Module …\n";
$modules = $client->fetchAllModules();
$submodules = $client->fetchAllSubmodules();
echo sprintf("  %d Module, %d Submodule\n", count($modules), count($submodules));

$rows = MosesEidCsv::read($csv);
$plan = $planner->plan($modules, $submodules, $rows, $trust_csv_ids);

$updates = $plan['updates'];
if ($limit !== null) {
    $updates = array_slice($updates, 0, $limit);
}

echo sprintf(
    "CSV: %d Zeilen — bereits ok: %d, Updates: %d (sende: %d), ohne Zuordnung: %d\n",
    count($rows),
    count($plan['skipped']),
    count($plan['updates']),
    count($updates),
    count($plan['unmatched'])
);

foreach ($updates as $update) {
    echo sprintf(
        "  [%s #%d] %s: %s -> %s\n",
        $update['entity'],
        $update['id'],
        $update['kurzname'] !== '' ? $update['kurzname'] : $update['name'],
        $update['current_eid'] !== '' ? $update['current_eid'] : '(leer)',
        $update['target_eid']
    );
}

if ($plan['unmatched'] !== []) {
    echo "\nNicht eindeutig zuordenbar (Auszug):\n";
    foreach (array_slice($plan['unmatched'], 0, 15) as $row) {
        echo sprintf(
            "  %s %s / %s -> %s\n",
            $row['type'],
            $row['kurzname'] ?? '',
            $row['name'] ?? '',
            $row['target_eid'] ?? ''
        );
    }
    if (count($plan['unmatched']) > 15) {
        echo '  … +' . (count($plan['unmatched']) - 15) . " weitere\n";
    }
}

if ($updates === []) {
    echo "\nKeine Updates nötig.\n";
    exit(0);
}

$xml = $builder->build($updates, !$dry_run);

if ($output !== null) {
    file_put_contents($output, $xml);
    echo "\nXML gespeichert: {$output}\n";
}

if ($dry_run) {
    echo "\nDry-Run — zum Senden: --execute (optional --output=…)\n";
    exit(0);
}

echo "\nSende Push-Import nach Moses …\n";
try {
    $response = $client->pushImportXml($xml);
    if (is_array($response)) {
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    } else {
        echo (string) $response . PHP_EOL;
    }
} catch (Throwable $e) {
    fwrite(STDERR, "Import fehlgeschlagen: {$e->getMessage()}\n");
    fwrite(STDERR, "Hinweis: Schreibzugriff auf POST /import ggf. bei MathPlan freischalten lassen.\n");
    if ($output === null) {
        $fallback = 'data/moses_eid_import_last.xml';
        @mkdir(dirname($fallback), 0775, true);
        file_put_contents($fallback, $xml);
        fwrite(STDERR, "XML zwischengespeichert: {$fallback}\n");
    }
    exit(2);
}

echo "Fertig.\n";
