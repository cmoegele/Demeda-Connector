<?php
/**
 * Legt Medizin Hauptcampus, Lehrgebäude und LGB-Räume per SQL in Stud.IP an.
 *
 * Aufruf: php cli/seed_lgb_rooms_sql.php
 */
declare(strict_types=1);

$db_host = getenv('DB_STUDIP_HOST') ?: 'localhost';
$db_name = getenv('DB_STUDIP_DATABASE') ?: 'studip';
$db_user = getenv('DB_STUDIP_USER') ?: 'studip';
$db_pass = getenv('DB_STUDIP_PASSWORD') ?: 'StudIP_Test_2026!';

$pdo = new PDO(
    "mysql:host={$db_host};dbname={$db_name};charset=utf8mb4",
    $db_user,
    $db_pass,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

const CAT_LOCATION = '05278c70d89ae99404727408ef111963';
const CAT_BUILDING = '3cbcc99c39476b8e2c8eef5381687461';
const CAT_HOERSAAL = '85d62e2a8a87a2924db8fc4ed3fde09d';
const CAT_UEBUNGSRAUM = '5a72dfe3f0c0295a8fe4e12c86d4c8f4';

const PROP_SEATS = '44fd30e8811d0d962582fa1a9c452bdd';
const PROP_ROOM_TYPE = '6fc3efd459a0d38ceb5d85eaf1f4451d';
const PROP_BOOKING_PUBLIC = '94514a9ff5b3336a03cb8b82c8eaf148';
const PROP_GEO = '282bd47d19f9df6469777fa5f46f57f0';
const PROP_ADDRESS = 'c4f13691419a6c12d38ad83daa926c7c';
const PROP_NUMBER = '5c01db06907efbcdc556b5688e70a6de';

const ID_CAMPUS = 'a1b2c3d4e5f60718293a4b5c6d7e8f90';
const ID_BUILDING = 'b2c3d4e5f60718293a4b5c6d7e8f90123';

/** @return array<int, array{name: string, seats: int, exam_wide: int, exam_narrow: int, external_id: string, hoersaal: bool}> */
function room_definitions(): array
{
    return [
        ['name' => 'großer Hörsaal LGB', 'seats' => 190, 'exam_wide' => 112, 'exam_narrow' => 56, 'external_id' => 'lgb-grosser-hoersaal', 'hoersaal' => true],
        ['name' => 'Hörsaal 3 LGB (01.026/01.027)', 'seats' => 85, 'exam_wide' => 28, 'exam_narrow' => 13, 'external_id' => 'lgb-hoersaal-3', 'hoersaal' => true],
        ['name' => 'Hörsaal 4 LGB (01.029/01.030)', 'seats' => 85, 'exam_wide' => 28, 'exam_narrow' => 13, 'external_id' => 'lgb-hoersaal-4', 'hoersaal' => true],
        ['name' => '01.001', 'seats' => 12, 'exam_wide' => 6, 'exam_narrow' => 3, 'external_id' => 'lgb-01.001', 'hoersaal' => false],
        ['name' => '01.002', 'seats' => 12, 'exam_wide' => 6, 'exam_narrow' => 3, 'external_id' => 'lgb-01.002', 'hoersaal' => false],
        ['name' => '01.003', 'seats' => 12, 'exam_wide' => 4, 'exam_narrow' => 2, 'external_id' => 'lgb-01.003', 'hoersaal' => false],
        ['name' => '01.004', 'seats' => 12, 'exam_wide' => 6, 'exam_narrow' => 3, 'external_id' => 'lgb-01.004', 'hoersaal' => false],
        ['name' => '01.005', 'seats' => 12, 'exam_wide' => 6, 'exam_narrow' => 3, 'external_id' => 'lgb-01.005', 'hoersaal' => false],
        ['name' => '01.006', 'seats' => 12, 'exam_wide' => 6, 'exam_narrow' => 3, 'external_id' => 'lgb-01.006', 'hoersaal' => false],
        ['name' => '01.007', 'seats' => 12, 'exam_wide' => 6, 'exam_narrow' => 3, 'external_id' => 'lgb-01.007', 'hoersaal' => false],
        ['name' => '01.008', 'seats' => 12, 'exam_wide' => 4, 'exam_narrow' => 2, 'external_id' => 'lgb-01.008', 'hoersaal' => false],
        ['name' => '01.010', 'seats' => 12, 'exam_wide' => 6, 'exam_narrow' => 3, 'external_id' => 'lgb-01.010', 'hoersaal' => false],
        ['name' => '01.011', 'seats' => 12, 'exam_wide' => 6, 'exam_narrow' => 3, 'external_id' => 'lgb-01.011', 'hoersaal' => false],
        ['name' => '01.014', 'seats' => 12, 'exam_wide' => 6, 'exam_narrow' => 3, 'external_id' => 'lgb-01.014', 'hoersaal' => false],
        ['name' => '01.015', 'seats' => 13, 'exam_wide' => 4, 'exam_narrow' => 2, 'external_id' => 'lgb-01.015', 'hoersaal' => false],
        ['name' => '01.016', 'seats' => 13, 'exam_wide' => 4, 'exam_narrow' => 2, 'external_id' => 'lgb-01.016', 'hoersaal' => false],
    ];
}

function resource_exists(PDO $pdo, string $id): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM resources WHERE id = ?');
    $stmt->execute([$id]);

    return (bool) $stmt->fetchColumn();
}

function find_building_id(PDO $pdo): ?string
{
    $stmt = $pdo->query(
        "SELECT r.id FROM resources r
         JOIN resource_categories rc ON r.category_id = rc.id
         WHERE rc.class_name = 'Building'
           AND (r.name LIKE '%Lehrgeb%' OR r.name LIKE '%LGB%')
         LIMIT 1"
    );
    $id = $stmt->fetchColumn();

    return $id !== false ? (string) $id : null;
}

function room_name_exists(PDO $pdo, string $building_id, string $name): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1 FROM resources WHERE parent_id = ? AND name = ? LIMIT 1'
    );
    $stmt->execute([$building_id, $name]);

    return (bool) $stmt->fetchColumn();
}

function insert_resource(
    PDO $pdo,
    string $id,
    string $parent_id,
    string $category_id,
    int $level,
    string $name
): void {
    $now = time();
    $stmt = $pdo->prepare(
        'INSERT INTO resources
            (id, parent_id, category_id, level, name, description, requestable, lockable, booking_plan_request, mkdate, chdate, sort_position)
         VALUES (?, ?, ?, ?, ?, ?, 1, 1, 1, ?, ?, 0)'
    );
    $stmt->execute([$id, $parent_id, $category_id, $level, $name, '', $now, $now]);
}

function upsert_property(PDO $pdo, string $resource_id, string $property_id, string $state): void
{
    $now = time();
    $stmt = $pdo->prepare(
        'INSERT INTO resource_properties (resource_id, property_id, state, mkdate, chdate)
         VALUES (?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE state = VALUES(state), chdate = VALUES(chdate)'
    );
    $stmt->execute([$resource_id, $property_id, $state, $now, $now]);
}

function store_moses_mapping(PDO $pdo, string $external_id, string $internal_id): void
{
    $check = $pdo->query("SHOW TABLES LIKE 'moses_import_mappings'");
    if (!$check->fetchColumn()) {
        return;
    }

    $now = time();
    $stmt = $pdo->prepare(
        'INSERT INTO moses_import_mappings (entity_type, external_id, internal_id, mkdate, chdate)
         VALUES (\'room\', ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE internal_id = VALUES(internal_id), chdate = VALUES(chdate)'
    );
    $stmt->execute([$external_id, $internal_id, $now, $now]);
}

$created = 0;
$skipped = 0;
$rooms = [];

$building_id = find_building_id($pdo);

if (!$building_id) {
    if (!resource_exists($pdo, ID_CAMPUS)) {
        insert_resource($pdo, ID_CAMPUS, '', CAT_LOCATION, 0, 'Medizin Hauptcampus');
        upsert_property($pdo, ID_CAMPUS, PROP_GEO, '+0.0000000+0.0000000+0.0CRSWGS_84/');
        echo "Campus angelegt: Medizin Hauptcampus\n";
    }

    if (!resource_exists($pdo, ID_BUILDING)) {
        insert_resource($pdo, ID_BUILDING, ID_CAMPUS, CAT_BUILDING, 1, 'Lehrgebäude');
        upsert_property($pdo, ID_BUILDING, PROP_ADDRESS, 'Universitätsklinikum Augsburg');
        upsert_property($pdo, ID_BUILDING, PROP_NUMBER, 'LGB');
        upsert_property($pdo, ID_BUILDING, PROP_GEO, '+0.0000000+0.0000000+0.0CRSWGS_84/');
        echo "Gebäude angelegt: Lehrgebäude\n";
    }

    $building_id = ID_BUILDING;
} else {
    echo "Vorhandenes Gebäude verwendet: {$building_id}\n";
}

foreach (room_definitions() as $definition) {
    if (room_name_exists($pdo, $building_id, $definition['name'])) {
        $skipped++;
        continue;
    }

    $room_id = md5('lgb-room-' . $definition['external_id']);
    $category = $definition['hoersaal'] ? CAT_HOERSAAL : CAT_UEBUNGSRAUM;

    insert_resource($pdo, $room_id, $building_id, $category, 2, $definition['name']);
    upsert_property($pdo, $room_id, PROP_SEATS, (string) $definition['seats']);
    upsert_property($pdo, $room_id, PROP_ROOM_TYPE, '');
    upsert_property($pdo, $room_id, PROP_BOOKING_PUBLIC, '1');
    store_moses_mapping($pdo, $definition['external_id'], $room_id);

    $created++;
    $rooms[] = $definition['name'];
}

echo "Neu angelegt: {$created}\n";
echo "Übersprungen: {$skipped}\n";
if ($rooms) {
    echo 'Räume: ' . implode(', ', $rooms) . "\n";
}
