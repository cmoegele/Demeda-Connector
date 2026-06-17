<?php
namespace MosesConnector;

use PDO;

/**
 * Legt fehlende Moses-Gebäude/Räume per SQL in Stud.IP an und pflegt Mappings.
 */
final class MosesGebaeudeRaumSqlImporter
{
    private const CAT_LOCATION = '05278c70d89ae99404727408ef111963';
    private const CAT_BUILDING = '3cbcc99c39476b8e2c8eef5381687461';
    private const CAT_HOERSAAL = '85d62e2a8a87a2924db8fc4ed3fde09';
    private const CAT_UEBUNGSRAUM = '5a72dfe3f0c0295a8fe4e12c86d4c8f4';
    private const PROP_SEATS = '44fd30e8811d0d962582fa1a9c452bdd';
    private const PROP_BOOKING_PUBLIC = '94514a9ff5b3336a03cb8b82c8eaf148';
    private const PROP_ADDRESS = 'c4f13691419a6c12d38ad83daa926c7c';
    private const PROP_NUMBER = '5c01db06907efbcdc556b5688e70a6de';

    private PDO $pdo;

    /** @var array<int, string> */
    private array $building_ids = [];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @param array{buildings: array<int, array<string, mixed>>, rooms: array<int, array<string, mixed>>} $payload
     * @return array{buildings: array{created: int, skipped: int}, rooms: array{created: int, skipped: int, mapped: int}}
     */
    public function import(array $payload): array
    {
        $building_stats = ['created' => 0, 'skipped' => 0];
        $room_stats     = ['created' => 0, 'skipped' => 0, 'mapped' => 0];

        foreach ($payload['buildings'] as $building) {
            $moses_id = (int) ($building['id'] ?? 0);
            if ($moses_id <= 0) {
                continue;
            }

            $internal = $this->resolveBuilding($building);
            if ($internal['created']) {
                $building_stats['created']++;
            } else {
                $building_stats['skipped']++;
            }
        }

        foreach ($payload['rooms'] as $room) {
            $moses_id = (int) ($room['id'] ?? 0);
            if ($moses_id <= 0) {
                continue;
            }

            $existing = ExternalIdMapping::findInternalId(
                ExternalIdMapping::TYPE_ROOM,
                (string) $moses_id
            );
            if ($existing) {
                $room_stats['skipped']++;
                continue;
            }

            $building_id = $this->building_ids[(int) ($room['gebaeudeId'] ?? 0)] ?? null;
            if (!$building_id) {
                continue;
            }

            $studip_room_id = $this->findRoomInBuilding($building_id, $room);
            $created = false;

            if (!$studip_room_id) {
                $studip_room_id = $this->createRoom($building_id, $room);
                $created = true;
            }

            if (!$studip_room_id) {
                continue;
            }

            ExternalIdMapping::storeAliases(
                ExternalIdMapping::TYPE_ROOM,
                $studip_room_id,
                (string) $moses_id,
                (string) ($room['eid'] ?? '')
            );

            if ($created) {
                $room_stats['created']++;
            } else {
                $room_stats['mapped']++;
            }
        }

        return [
            'buildings' => $building_stats,
            'rooms'     => $room_stats,
        ];
    }

    /**
     * @param array<string, mixed> $building
     * @return array{id: string, created: bool}
     */
    private function resolveBuilding(array $building): array
    {
        $moses_id = (int) $building['id'];
        $existing = ExternalIdMapping::findInternalId(
            ExternalIdMapping::TYPE_BUILDING,
            (string) $moses_id
        );
        if ($existing) {
            $this->building_ids[$moses_id] = $existing;

            return ['id' => $existing, 'created' => false];
        }

        $by_name = $this->findBuildingByName((string) $building['name']);
        if ($by_name) {
            $this->storeBuildingMapping($moses_id, $by_name, $building);
            $this->building_ids[$moses_id] = $by_name;

            return ['id' => $by_name, 'created' => false];
        }

        $location_id = $this->resolveLocation((string) ($building['campusEid'] ?? 'Medizin Hauptcampus'));
        $building_id = substr(md5('moses-building-' . $moses_id), 0, 32);

        if (!$this->resourceExists($building_id)) {
            $this->insertResource(
                $building_id,
                $location_id,
                self::CAT_BUILDING,
                1,
                (string) $building['name']
            );
            if (!empty($building['adresse'])) {
                $this->upsertProperty($building_id, self::PROP_ADDRESS, (string) $building['adresse']);
            }
            if (!empty($building['eid'])) {
                $this->upsertProperty($building_id, self::PROP_NUMBER, (string) $building['eid']);
            }
        }

        $this->storeBuildingMapping($moses_id, $building_id, $building);
        $this->building_ids[$moses_id] = $building_id;

        return ['id' => $building_id, 'created' => true];
    }

  /**
   * @param array<string, mixed> $building
   */
    private function storeBuildingMapping(int $moses_id, string $internal_id, array $building): void
    {
        ExternalIdMapping::storeAliases(
            ExternalIdMapping::TYPE_BUILDING,
            $internal_id,
            (string) $moses_id,
            (string) ($building['eid'] ?? '')
        );
    }

    private function resolveLocation(string $campus_name): string
    {
        $stmt = $this->pdo->prepare(
            "SELECT r.id FROM resources r
             JOIN resource_categories rc ON r.category_id = rc.id
             WHERE rc.class_name = 'Location' AND r.name = ?
             LIMIT 1"
        );
        $stmt->execute([$campus_name]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (string) $id;
        }

        $fallback_names = ['Medizin Hauptcampus', 'Universität Hauptcampus'];
        foreach ($fallback_names as $name) {
            $stmt->execute([$name]);
            $id = $stmt->fetchColumn();
            if ($id !== false) {
                return (string) $id;
            }
        }

        $location_id = substr(md5('moses-campus-' . $campus_name), 0, 32);
        if (!$this->resourceExists($location_id)) {
            $this->insertResource($location_id, '', self::CAT_LOCATION, 0, $campus_name);
        }

        return $location_id;
    }

    private function findBuildingByName(string $name): ?string
    {
        $stmt = $this->pdo->prepare(
            "SELECT r.id FROM resources r
             JOIN resource_categories rc ON r.category_id = rc.id
             WHERE rc.class_name = 'Building' AND r.name = ?
             LIMIT 1"
        );
        $stmt->execute([$name]);
        $id = $stmt->fetchColumn();

        return $id !== false ? (string) $id : null;
    }

    /**
     * @param array<string, mixed> $room
     */
    private function findRoomInBuilding(string $building_id, array $room): ?string
    {
        $candidates = array_unique(array_filter([
            $this->displayRoomName($room),
            trim((string) ($room['name'] ?? '')),
            trim((string) ($room['nummer'] ?? '')),
        ]));

        foreach ($candidates as $name) {
            $stmt = $this->pdo->prepare(
                'SELECT id FROM resources WHERE parent_id = ? AND name = ? LIMIT 1'
            );
            $stmt->execute([$building_id, $name]);
            $id = $stmt->fetchColumn();
            if ($id !== false) {
                return (string) $id;
            }
        }

        $norm = $this->normalizeRoomName((string) ($room['name'] ?? ''));
        if ($norm !== '') {
            $stmt = $this->pdo->prepare(
                'SELECT id, name FROM resources WHERE parent_id = ?'
            );
            $stmt->execute([$building_id]);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                if ($this->normalizeRoomName((string) $row['name']) === $norm) {
                    return (string) $row['id'];
                }
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $room
     */
    private function createRoom(string $building_id, array $room): ?string
    {
        $room_id = substr(md5('moses-room-' . ($room['id'] ?? uniqid('', true))), 0, 32);
        $name    = $this->displayRoomName($room);
        $hoersaal = stripos((string) ($room['raumtypEid'] ?? ''), 'hörsaal') !== false
            || stripos($name, 'hörsaal') !== false;

        $this->insertResource(
            $room_id,
            $building_id,
            $hoersaal ? self::CAT_HOERSAAL : self::CAT_UEBUNGSRAUM,
            2,
            $name
        );

        $seats = max(0, (int) ($room['anzahlPlaetze'] ?? 0));
        if ($seats > 0) {
            $this->upsertProperty($room_id, self::PROP_SEATS, (string) $seats);
        }
        $this->upsertProperty($room_id, self::PROP_BOOKING_PUBLIC, '1');

        return $room_id;
    }

    /**
     * @param array<string, mixed> $room
     */
    private function displayRoomName(array $room): string
    {
        $norm = $this->normalizeRoomName((string) ($room['name'] ?? ''));
        if ($norm !== '' && preg_match('/^\d+\.\d+/', $norm)) {
            return $norm;
        }

        if (!empty($room['nummer'])) {
            return trim((string) $room['nummer']);
        }

        return trim((string) ($room['name'] ?? 'Raum'));
    }

    private function normalizeRoomName(string $name): string
    {
        $name = trim($name);
        $name = preg_replace('/^LGB\s+/iu', '', $name) ?? $name;

        return trim($name);
    }

    private function resourceExists(string $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM resources WHERE id = ?');
        $stmt->execute([$id]);

        return (bool) $stmt->fetchColumn();
    }

    private function insertResource(
        string $id,
        string $parent_id,
        string $category_id,
        int $level,
        string $name
    ): void {
        $now = time();
        $stmt = $this->pdo->prepare(
            'INSERT INTO resources
                (id, parent_id, category_id, level, name, description, requestable, lockable, booking_plan_request, mkdate, chdate, sort_position)
             VALUES (?, ?, ?, ?, ?, ?, 1, 1, 1, ?, ?, 0)'
        );
        $stmt->execute([$id, $parent_id, $category_id, $level, $name, '', $now, $now]);
    }

    private function upsertProperty(string $resource_id, string $property_id, string $state): void
    {
        $now = time();
        $stmt = $this->pdo->prepare(
            'INSERT INTO resource_properties (resource_id, property_id, state, mkdate, chdate)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE state = VALUES(state), chdate = VALUES(chdate)'
        );
        $stmt->execute([$resource_id, $property_id, $state, $now, $now]);
    }
}
