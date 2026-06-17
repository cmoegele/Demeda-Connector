#!/usr/bin/env php
<?php
declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'MosesConnector\\')) {
        return;
    }

    $path = dirname(__DIR__) . '/lib/' . str_replace('\\', '/', substr($class, 15)) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

$file = $argv[1] ?? '';
if ($file === '' || !is_readable($file)) {
    fwrite(STDERR, "Bitte lesbare CSV-Datei angeben.\n");
    fwrite(STDERR, "Beispiel: php cli/import_moses_csv_schedule.php /home/.../Moses-export.csv\n");
    exit(1);
}

try {
    $result = (new MosesConnector\MosesCsvScheduleImporter())->importFile($file, $file);
} catch (Throwable $e) {
    fwrite(STDERR, 'Import fehlgeschlagen: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

echo "Datei: {$result['source']}\n";
echo "Vorherige CSV-Buchungen gelöscht: {$result['deleted']}\n";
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
