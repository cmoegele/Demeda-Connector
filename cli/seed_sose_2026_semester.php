#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * Legt SoSe 2026 in Stud.IP (semester_data) an, falls noch nicht vorhanden.
 */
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

$semester_id = 'a1b2c3d4e5f6789012345678sose2026';
$now = time();

$check = $pdo->prepare('SELECT semester_id FROM semester_data WHERE name = ? OR semester_token = ? LIMIT 1');
$check->execute(['SoSe 2026', 'SoSe 26']);
$existing = $check->fetchColumn();
if ($existing) {
    echo "SoSe 2026 existiert bereits: {$existing}\n";
    exit(0);
}

$insert = $pdo->prepare(
    'INSERT INTO semester_data
        (semester_id, name, semester_token, beginn, ende, vorles_beginn, vorles_ende, visible, mkdate, chdate)
     VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?)'
);

$insert->execute([
    $semester_id,
    'SoSe 2026',
    'SoSe 26',
    strtotime('2026-04-01 00:00:00'),
    strtotime('2026-09-30 23:59:59'),
    strtotime('2026-04-14 00:00:00'),
    strtotime('2026-07-18 23:59:59'),
    $now,
    $now,
]);

echo "SoSe 2026 angelegt (semester_id={$semester_id}).\n";
echo "Hinweis: Stud.IP-Cache für Semester ggf. leeren oder Seite neu laden.\n";
