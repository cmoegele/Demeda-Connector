#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * Importiert mehrere Moses-CSV-Exporte kumulativ (pro Datei nur eigene Buchungen ersetzen).
 *
 * Aufruf:
 *   php cli/import_all_moses_csv_schedules.php /pfad/zu/csv-ordner
 */
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'MosesConnector\\')) {
        return;
    }

    $path = dirname(__DIR__) . '/lib/' . str_replace('\\', '/', substr($class, 15)) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

$dir = $argv[1] ?? '/home/moegelch-test/Downloads';
$files = glob(rtrim($dir, '/') . '/Moses-export-*.csv') ?: [];
sort($files);

if (!$files) {
    fwrite(STDERR, "Keine Moses-export-*.csv in {$dir} gefunden.\n");
    exit(1);
}

$importer = new MosesConnector\MosesCsvScheduleImporter();
$total_imported = 0;

foreach ($files as $file) {
    echo PHP_EOL . '=== ' . basename($file) . ' ===' . PHP_EOL;
    try {
        $result = $importer->importFile($file);
    } catch (Throwable $e) {
        fwrite(STDERR, 'Fehler: ' . $e->getMessage() . PHP_EOL);
        continue;
    }

    echo "Importiert: {$result['imported']}, Online/ohne Ort: {$result['skipped_online']}, ungemappt: {$result['skipped_nomap']}\n";
    $total_imported += $result['imported'];
}

echo PHP_EOL . "Gesamt importiert (alle Dateien): {$total_imported}\n";
exit(0);
