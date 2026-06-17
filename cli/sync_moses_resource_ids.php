#!/usr/bin/env php
<?php
/**
 * Ordnet Moses-API-Raum- und Gebäude-IDs Stud.IP-Ressourcen zu.
 *
 * Aufruf (live API):
 *   MOSES_API_URL=https://moses.example/api MOSES_API_TOKEN=secret \
 *     php cli/sync_moses_resource_ids.php
 *
 * Aufruf (JSON-Export aus Moses):
 *   php cli/sync_moses_resource_ids.php --json=/pfad/zu/moses-raeume.json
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

$options = getopt('', ['json:', 'api-url:', 'api-token:', 'dry-run']);

$json_file = $options['json'] ?? null;
$api_url   = $options['api-url'] ?? getenv('MOSES_API_URL') ?: '';
$api_token = $options['api-token'] ?? getenv('MOSES_API_TOKEN') ?: '';
$dry_run   = array_key_exists('dry-run', $options);

try {
    if ($json_file) {
        if (!is_readable($json_file)) {
            throw new RuntimeException("JSON-Datei nicht lesbar: {$json_file}");
        }

        $payload = json_decode((string) file_get_contents($json_file), true, 512, JSON_THROW_ON_ERROR);
        $mapper  = new MosesConnector\ResourceIdMapper();
        $result  = $mapper->syncFromPayload($payload);
        $source  = "JSON {$json_file}";
    } elseif ($api_url && $api_token) {
        $mapper = new MosesConnector\ResourceIdMapper(
            MosesConnector\MosesAPI::create($api_url, $api_token)
        );
        $result = $mapper->sync();
        $source = "API {$api_url}";
    } else {
        throw new RuntimeException(
            'Bitte MOSES_API_URL/MOSES_API_TOKEN setzen oder --json=… angeben.'
        );
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Fehler: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

if ($dry_run) {
    echo "[Dry-Run] Quelle: {$source}\n";
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    exit(0);
}

print_result('Gebäude', $result['buildings']);
print_result('Räume', $result['rooms']);

if (!empty($result['errors'])) {
    fwrite(STDERR, "Fehler:\n- " . implode("\n- ", $result['errors']) . PHP_EOL);
    exit(1);
}

exit(0);

/**
 * @param array{mapped: int, skipped: int, unmatched: array<int, array<string, mixed>>} $part
 */
function print_result(string $label, array $part): void
{
    echo "{$label}: {$part['mapped']} zugeordnet, {$part['skipped']} übersprungen\n";

    if (!$part['unmatched']) {
        return;
    }

    echo "{$label} ohne Treffer:\n";
    foreach ($part['unmatched'] as $row) {
        echo '  - Moses #' . ($row['moses_id'] ?? '?')
            . ' "' . ($row['name'] ?? '') . '"'
            . (isset($row['eid']) && $row['eid'] ? ' eid=' . $row['eid'] : '')
            . PHP_EOL;
    }
}
