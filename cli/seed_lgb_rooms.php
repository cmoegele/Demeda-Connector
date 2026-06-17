#!/usr/bin/env php
<?php
/**
 * Legt Campus, Lehrgebäude (LGB) und Beispielräume in Stud.IP an.
 *
 * Aufruf:
 *   php cli/seed_lgb_rooms.php
 */
$studip_base = getenv('STUDIP_BASE_PATH') ?: '/home/moegelch-test/studip-test-writable';

if (!is_dir($studip_base)) {
    fwrite(STDERR, "Stud.IP-Basis nicht gefunden: {$studip_base}\n");
    exit(1);
}

chdir($studip_base . '/cli');
require $studip_base . '/cli/studip_cli_env.inc.php';
require $studip_base . '/public/plugins_packages/MosesConnector/bootstrap.php';

$result = (new MosesConnector\Seed\LgbCampusSeeder())->seed();

echo "Campus: " . ($result['location']?->name ?? '-') . PHP_EOL;
echo "Gebäude: " . ($result['building']?->name ?? '-') . PHP_EOL;
echo "Neu angelegt: {$result['created']}" . PHP_EOL;
echo "Übersprungen: {$result['skipped']}" . PHP_EOL;

if ($result['rooms']) {
    echo "Räume: " . implode(', ', $result['rooms']) . PHP_EOL;
}

if ($result['errors']) {
    fwrite(STDERR, "Fehler:\n- " . implode("\n- ", $result['errors']) . PHP_EOL);
    exit(1);
}

exit(0);
