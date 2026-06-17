#!/usr/bin/env php
<?php
/**
 * Importiert Moses-Gebäude/Raum-Export (Gebaeude + Raum JSON) nach Stud.IP.
 *
 * Aufruf:
 *   php cli/import_moses_gebaeude_raum.php /pfad/Moses_Gebaude_Raum.txt
 */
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

$file = $argv[1] ?? '/home/moegelch-test/Downloads/Moses_Gebaude_Raum.txt';

try {
    $payload = MosesConnector\MosesGebaeudeRaumParser::parseFile($file);
} catch (Throwable $e) {
    fwrite(STDERR, 'Parse-Fehler: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

echo 'Quelle: ' . $file . PHP_EOL;
echo 'Gebäude in Datei: ' . count($payload['buildings']) . PHP_EOL;
echo 'Räume in Datei: ' . count($payload['rooms']) . PHP_EOL;

$mapper = new MosesConnector\ResourceIdMapper();
$mapped = $mapper->syncFromPayload($payload);

echo PHP_EOL . '=== Zuordnung bestehender Ressourcen ===' . PHP_EOL;
print_part('Gebäude', $mapped['buildings']);
print_part('Räume', $mapped['rooms']);

$host = getenv('DB_STUDIP_HOST') ?: 'localhost';
$db   = getenv('DB_STUDIP_DATABASE') ?: 'studip';
$user = getenv('DB_STUDIP_USER') ?: 'studip';
$pass = getenv('DB_STUDIP_PASSWORD') ?: 'StudIP_Test_2026!';

$pdo = new PDO(
    "mysql:host={$host};dbname={$db};charset=utf8mb4",
    $user,
    $pass,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$importer = new MosesConnector\MosesGebaeudeRaumSqlImporter($pdo);
$created  = $importer->import($payload);

echo PHP_EOL . '=== Anlage fehlender Ressourcen ===' . PHP_EOL;
echo "Gebäude neu: {$created['buildings']['created']}, übersprungen: {$created['buildings']['skipped']}\n";
echo "Räume neu: {$created['rooms']['created']}, gemappt: {$created['rooms']['mapped']}, übersprungen: {$created['rooms']['skipped']}\n";

$mapped2 = $mapper->syncFromPayload($payload);
echo PHP_EOL . '=== Zuordnung nach Import ===' . PHP_EOL;
print_part('Gebäude', $mapped2['buildings']);
print_part('Räume', $mapped2['rooms']);

exit(0);

/**
 * @param array{mapped: int, skipped: int, unmatched: array<int, array<string, mixed>>} $part
 */
function print_part(string $label, array $part): void
{
    echo "{$label}: {$part['mapped']} zugeordnet, {$part['skipped']} übersprungen\n";
    if (!$part['unmatched']) {
        return;
    }

    $shown = 0;
    foreach ($part['unmatched'] as $row) {
        if ($shown >= 15) {
            echo "  … und " . (count($part['unmatched']) - $shown) . " weitere ohne Treffer\n";
            break;
        }
        echo '  - #' . ($row['moses_id'] ?? '?') . ' "' . ($row['name'] ?? '') . "\"\n";
        $shown++;
    }
}
