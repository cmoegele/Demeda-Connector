#!/usr/bin/env php
<?php
/**
 * Phase 1: Öffentliche Belegungspläne für Raumdisplays aktivieren.
 *
 * Aufruf in Stud.IP-Umgebung (mit geladenem Framework):
 *   php cli/enable_public_room_plans.php
 */
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'MosesConnector\\')) {
        return;
    }

    $path = dirname(__DIR__) . '/lib/' . str_replace('\\', '/', substr($class, 15)) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

if (!class_exists(\Room::class)) {
    fwrite(STDERR, "Stud.IP-Klassen nicht verfügbar. Bitte in der Stud.IP-Instanz ausführen "
        . "oder Migration 13_room_display.php aktivieren.\n");
    exit(1);
}

$result = MosesConnector\RoomDisplay\PublicPlanSetup::enable();

echo "RESOURCES_SHOW_PUBLIC_ROOM_PLANS: " . ($result['resources_show_public'] ? '1' : '0') . PHP_EOL;
echo "Räume aktualisiert: {$result['rooms_updated']}" . PHP_EOL;
