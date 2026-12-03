#!/usr/bin/env php
<?php
/**
 * Installiert MosesConnector in der Stud.IP-Datenbank (PDO, ohne volles CLI).
 */
declare(strict_types=1);

$host = getenv('DB_STUDIP_HOST') ?: 'localhost';
$db   = getenv('DB_STUDIP_DATABASE') ?: 'studip';
$user = getenv('DB_STUDIP_USER') ?: 'studip';
$pass = getenv('DB_STUDIP_PASSWORD') ?: '';

if ($pass === '') {
    fwrite(STDERR, "FEHLER: Umgebungsvariable DB_STUDIP_PASSWORD setzen.\n");
    exit(1);
}

$pdo = new PDO(
    "mysql:host={$host};dbname={$db};charset=utf8mb4",
    $user,
    $pass,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$now = time();

echo "Datenbank: {$db}@{$host}\n";

$pdo->exec("CREATE TABLE IF NOT EXISTS `moses_users` (
    `user_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(128) CHARACTER SET latin1 COLLATE latin1_bin NOT NULL,
    `password` VARCHAR(128) NOT NULL,
    `blocked` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
    `mkdate` INT(11) UNSIGNED NOT NULL,
    PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS `moses_auth_tokens` (
    `token_id` CHAR(32) CHARACTER SET latin1 COLLATE latin1_bin NOT NULL,
    `user_id` INT(11) UNSIGNED NOT NULL,
    `expires` INT(11) UNSIGNED NOT NULL,
    `mkdate` INT(11) UNSIGNED NOT NULL,
    PRIMARY KEY (`token_id`),
    KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS `moses_topic_history` (
    `topic_id` CHAR(32) CHARACTER SET latin1 COLLATE latin1_bin NOT NULL,
    `previous_id` CHAR(32) CHARACTER SET latin1 COLLATE latin1_bin NOT NULL,
    PRIMARY KEY (`topic_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS `moses_basegroups` (
    `basegroup_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `semester_id` CHAR(32) CHARACTER SET latin1 COLLATE latin1_bin NOT NULL,
    `name` VARCHAR(256) DEFAULT NULL,
    `mkdate` INT(11) UNSIGNED NOT NULL,
    `chdate` INT(11) UNSIGNED NOT NULL,
    PRIMARY KEY (`basegroup_id`),
    KEY `semester_id` (`semester_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS `moses_basegroup_users` (
    `basegroup_id` INT(11) UNSIGNED NOT NULL,
    `user_id` CHAR(32) CHARACTER SET latin1 COLLATE latin1_bin NOT NULL,
    `mkdate` INT(11) UNSIGNED NOT NULL,
    PRIMARY KEY (`basegroup_id`, `user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS `moses_base_groups` (
    `semester_id` CHAR(32) CHARACTER SET latin1 COLLATE latin1_bin NOT NULL,
    `group_id` INT(11) UNSIGNED NOT NULL,
    `name` VARCHAR(256) NOT NULL,
    `fach_semester` TINYINT(2) UNSIGNED NOT NULL,
    PRIMARY KEY (`semester_id`, `group_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS `moses_base_group_relations` (
    `semester_id` CHAR(32) CHARACTER SET latin1 COLLATE latin1_bin NOT NULL,
    `group_id` INT(11) UNSIGNED NOT NULL,
    `range_id` CHAR(32) CHARACTER SET latin1 COLLATE latin1_bin NOT NULL,
    `range_type` ENUM('statusgroup', 'date') CHARACTER SET latin1 COLLATE latin1_bin NOT NULL,
    PRIMARY KEY (`semester_id`, `group_id`, `range_id`, `range_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$config_entries = [
    ['MOSES_INSTITUTES', '[]', 'array', 'Berücksichtigte Fakultäten/Einrichtungen'],
    ['MOSES_ROOMS', '[]', 'array', 'Auswahl der Räume'],
    ['MOSES_REQUESTABLE_ROOMS', '[]', 'array', 'Räume nur mit Anfragen'],
    ['MOSES_ORGANISATIONSEINHEITEN', '[]', 'array', 'Organisationseinheiten für die Räume'],
    ['MOSES_DEGREE_ID', '', 'string', 'Abschluss, der berücksichtigt werden soll'],
    ['MOSES_ROOM_USER', '', 'string', 'Verantwortliche Person für die Räume'],
    ['MOSES_SUBJECT_ID', '', 'string', 'Fach, das berücksichigt werden soll'],
    ['MOSES_API_URL', '', 'string', 'URL zur API'],
    ['MOSES_API_TOKEN', '', 'string', 'Authentication Token für den Import'],
    ['MOSES_LOCATION_ID', '', 'string', 'Standort für neu importierte Gebäude'],
    ['MOSES_ROOM_DISPLAY_REFRESH_SECONDS', '60', 'integer', 'Auto-Refresh Raumdisplay'],
    ['MOSES_ROOM_DISPLAY_RESET_SECONDS', '120', 'integer', 'Inaktivität bis Wochen-Reset'],
    ['MOSES_TEMP_BOOKING_MIN_DAYS', '1', 'integer', 'Veraltet: Mindestdauer in Tagen (siehe MOSES_TEMP_BOOKING_MIN_HOURS)'],
    ['MOSES_TEMP_BOOKING_MAX_DAYS', '7', 'integer', 'Veraltet: Höchstdauer in Tagen (siehe MOSES_TEMP_BOOKING_MAX_HOURS)'],
    ['MOSES_TEMP_BOOKING_MIN_HOURS', '1', 'integer', 'Veraltet: Mindestdauer in Stunden (siehe MOSES_TEMP_BOOKING_MIN_MINUTES)'],
    ['MOSES_TEMP_BOOKING_MAX_HOURS', '8', 'integer', 'Höchstdauer temporärer Buchungen in Stunden'],
    ['MOSES_TEMP_BOOKING_MIN_MINUTES', '15', 'integer', 'Mindestdauer temporärer Buchungen in Minuten'],
    ['MOSES_KIOSK_BOOKING_ENABLED', '1', 'boolean', 'Raumbuchung am Türschild und im Browser anbieten. Aus = kein Buchen und kein Stornieren.'],
    ['MOSES_KIOSK_CANCEL_EMAIL', '', 'string', 'Zusätzliche Empfängeradresse für Stornierungs-Mails (Kopie)'],
    ['MOSES_KIOSK_MAIL_FROM', '', 'string', 'Absenderadresse der Kiosk-Mails, leer = Stud.IP-Absender'],
    ['MOSES_ROOM_DISPLAY_HINT', '', 'string', 'Hinweistext unter dem Raumnamen (z. B. Türöffnung)'],
];

$insert_config = $pdo->prepare(
    "INSERT IGNORE INTO config (`field`, `value`, `type`, `range`, `section`, `mkdate`, `chdate`, `description`)
     VALUES (?, ?, ?, 'global', 'Moses-Connector', ?, ?, ?)"
);
foreach ($config_entries as [$field, $value, $type, $description]) {
    $insert_config->execute([$field, $value, $type, $now, $now, $description]);
}

$pdo->exec("UPDATE config SET value='1', chdate={$now} WHERE field='RESOURCES_SHOW_PUBLIC_ROOM_PLANS'");

$pdo->exec(
    "INSERT INTO resource_properties (resource_id, property_id, state, mkdate, chdate)
     SELECT r.id, '94514a9ff5b3336a03cb8b82c8eaf148', '1', {$now}, {$now}
     FROM resources r
     JOIN resource_categories rc ON r.category_id = rc.id
     WHERE rc.class_name = 'Room'
     ON DUPLICATE KEY UPDATE state='1', chdate={$now}"
);

$pdo->exec(
    "UPDATE resources r
     JOIN resource_categories rc ON r.category_id = rc.id
     SET r.requestable = 1, r.chdate = {$now}
     WHERE rc.class_name = 'Room' AND r.requestable = 0"
);

$stmt = $pdo->query("SELECT roleid FROM roles WHERE rolename = 'MosesConnector::Admin' LIMIT 1");
$role_id = $stmt->fetchColumn();
if (!$role_id) {
    $pdo->exec("INSERT INTO roles (rolename, system) VALUES ('MosesConnector::Admin', 'n')");
    $role_id = $pdo->lastInsertId();
    $perm = $pdo->prepare("INSERT IGNORE INTO roles_studipperms (roleid, permname) VALUES (?, 'root')");
    $perm->execute([$role_id]);
}

$stmt = $pdo->query("SELECT pluginid FROM plugins WHERE pluginclassname = 'MosesConnector' LIMIT 1");
$plugin_id = $stmt->fetchColumn();
if (!$plugin_id) {
    $pos = (int) $pdo->query('SELECT COALESCE(MAX(navigationpos), 0) + 1 FROM plugins')->fetchColumn();
    $insert = $pdo->prepare(
        "INSERT INTO plugins (pluginname, pluginclassname, pluginpath, plugintype, enabled, navigationpos)
         VALUES ('Moses-Connector', 'MosesConnector', 'UOL/MosesConnector', 'SystemPlugin', 'yes', ?)"
    );
    $insert->execute([$pos]);
    $plugin_id = $pdo->lastInsertId();
    echo "Plugin registriert (ID {$plugin_id}).\n";
} else {
    $pdo->exec("UPDATE plugins SET enabled='yes', pluginpath='UOL/MosesConnector' WHERE pluginid={$plugin_id}");
    echo "Plugin bereits registriert (ID {$plugin_id}), aktiviert.\n";
}

$pdo->exec(
    "INSERT IGNORE INTO roles_plugins (roleid, pluginid)
     SELECT roleid, {$plugin_id} FROM roles WHERE system = 'y'"
);

$pdo->exec("INSERT IGNORE INTO roles_studipperms (roleid, permname) VALUES (7, 'nobody')");
$pdo->exec("INSERT IGNORE INTO roles_user (roleid, userid, institut_id) VALUES (7, 'nobody', '')");

$pdo->exec(
    "DELETE FROM cache WHERE cache_key LIKE 'StudipCachedArray/roles/plugin%'
     OR cache_key LIKE 'StudipCachedArray/roles/user%'"
);

$root_users = $pdo->query("SELECT user_id FROM auth_user_md5 WHERE perms = 'root'");
$assign_admin = $pdo->prepare(
    "INSERT IGNORE INTO roles_user (roleid, userid, institut_id) VALUES (?, ?, '')"
);
while ($row = $root_users->fetch(PDO::FETCH_ASSOC)) {
    $assign_admin->execute([$role_id, $row['user_id']]);
}

$pdo->exec(
    "INSERT INTO schema_version (domain, branch, version)
     VALUES ('Moses-Connector', '0', 14)
     ON DUPLICATE KEY UPDATE version = GREATEST(version, 14)"
);

$room_count = (int) $pdo->query(
    "SELECT COUNT(*) FROM resources r
     JOIN resource_categories rc ON r.category_id = rc.id
     JOIN resource_properties rp ON rp.resource_id = r.id
       AND rp.property_id = '94514a9ff5b3336a03cb8b82c8eaf148' AND rp.state = '1'
     WHERE rc.class_name = 'Room'"
)->fetchColumn();

echo "Öffentliche Räume: {$room_count}\n";
echo "PDO-Installation abgeschlossen.\n";
