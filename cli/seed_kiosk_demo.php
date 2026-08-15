#!/usr/bin/env php
<?php
/**
 * Legt Studienbereiche (Humanmedizin), Demo-Veranstaltungen und Kiosk-Belegungen an.
 *
 * Beispiele:
 *   php cli/seed_kiosk_demo.php 4
 *   php cli/seed_kiosk_demo.php --until=2026-09-30
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/Seed/KioskDemoSeeder.php';

use MosesConnector\Seed\KioskDemoSeeder;

$weeks = 4;
$until = null;

$options = getopt('', ['until:', 'weeks:', 'help']);
if (isset($options['help'])) {
    echo "Kiosk-Demo: Studienbereiche, Veranstaltungen, Belegungen in SR1.2 / SR1.3 / 01.003\n\n";
    echo "  php cli/seed_kiosk_demo.php [WOCHEN]\n";
    echo "  php cli/seed_kiosk_demo.php --weeks=10\n";
    echo "  php cli/seed_kiosk_demo.php --until=2026-09-30\n";
    exit(0);
}

if (!empty($options['until'])) {
    $until = DateTimeImmutable::createFromFormat('Y-m-d', (string) $options['until']);
    if (!$until) {
        fwrite(STDERR, "Ungültiges --until=YYYY-MM-DD\n");
        exit(1);
    }
    $until = $until->setTime(23, 59, 59);
} elseif (!empty($options['weeks'])) {
    $weeks = max(1, min(52, (int) $options['weeks']));
} elseif (isset($argv[1]) && is_numeric($argv[1])) {
    $weeks = max(1, min(52, (int) $argv[1]));
}

try {
    $seeder = new KioskDemoSeeder();
    $result = $seeder->seedAll($weeks, $until);

    echo "Demeda Kiosk-Demo Seed\n";
    echo "======================\n";
    echo "Studienbereiche:      {$result['study_areas']}\n";
    echo "Demo-Veranstaltungen: {$result['courses']}\n";
    echo "Räume öffentlich:     {$result['rooms_public']}\n";
    echo "Zeitraum:             {$result['from']} → {$result['until']} ({$result['weeks']} Wochen)\n";
    echo "Kiosk-Buchungen:      {$result['bookings']}\n";
    echo "\nRäume:\n";
    echo "  SR1.2, SR1.3, 01.003\n";
    echo "\nStud.IP: Administration → Veranstaltungshierarchie\n";
    echo "Kiosk-URLs: Tools → Raumdisplays\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'FEHLER: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
