#!/usr/bin/env php
<?php
/**
 * Legt Studienbereiche (Humanmedizin), Demo-Veranstaltungen und Kiosk-Belegungen an.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/Seed/KioskDemoSeeder.php';

use MosesConnector\Seed\KioskDemoSeeder;

$weeks = 4;
if (isset($argv[1]) && is_numeric($argv[1])) {
    $weeks = max(1, min(12, (int) $argv[1]));
}

try {
    $seeder = new KioskDemoSeeder();
    $result = $seeder->seedAll($weeks);

    echo "Demeda Kiosk-Demo Seed\n";
    echo "======================\n";
    echo "Studienbereiche:     {$result['study_areas']}\n";
    echo "Demo-Veranstaltungen: {$result['courses']}\n";
    echo "Räume öffentlich:    {$result['rooms_public']}\n";
    echo "Kiosk-Buchungen:     {$result['bookings']} ({$weeks} Wochen)\n";
    echo "\nRäume:\n";
    echo "  SR1.2, SR1.3, 01.003\n";
    echo "\nStud.IP: Administration → Veranstaltungshierarchie\n";
    echo "Kiosk-URLs: Tools → Raumdisplays\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'FEHLER: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
