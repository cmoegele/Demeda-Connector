<?php
namespace MosesConnector;

use MosesConnector\Moses\Building as MosesBuilding;
use MosesConnector\Moses\Room as MosesRoom;
use PDO;

/**
 * Ordnet Moses-API-IDs (Gebäude/Räume) bestehenden Stud.IP-Ressourcen zu.
 */
final class ResourceIdMapper
{
    private ?MosesAPI $api;

    /** @var array<string, string> */
    private array $building_map = [];

    /** @var array<string, array{id: string, name: string, parent_id: string, building_name: string, seats: ?int}> */
    private array $studip_rooms = [];

    /** @var array<string, array{id: string, name: string}> */
    private array $studip_buildings = [];

    public function __construct(?MosesAPI $api = null)
    {
        $this->api = $api;
    }

    /**
     * @return array{
     *   buildings: array{mapped: int, skipped: int, unmatched: array<int, array<string, mixed>>},
     *   rooms: array{mapped: int, skipped: int, unmatched: array<int, array<string, mixed>>},
     *   errors: string[]
     * }
     */
    public function sync(): array
    {
        if (!$this->api) {
            throw new \RuntimeException('MosesAPI ist nicht konfiguriert.');
        }

        $this->loadStudipResources();

        return [
            'buildings' => $this->syncBuildings($this->api->fetchBuildings()),
            'rooms'     => $this->syncRooms($this->api->fetchRooms()),
            'errors'    => [],
        ];
    }

    /**
     * @param array{buildings?: array<int, array<string, mixed>>, rooms?: array<int, array<string, mixed>>} $payload
     * @return array{
     *   buildings: array{mapped: int, skipped: int, unmatched: array<int, array<string, mixed>>},
     *   rooms: array{mapped: int, skipped: int, unmatched: array<int, array<string, mixed>>},
     *   errors: string[]
     * }
     */
    public function syncFromPayload(array $payload): array
    {
        $this->loadStudipResources();

        $buildings = [];
        foreach ($payload['buildings'] ?? [] as $row) {
            $buildings[] = MosesBuilding::createFromArray($row);
        }

        $rooms = [];
        foreach ($payload['rooms'] ?? [] as $row) {
            $rooms[] = MosesRoom::createFromArray($row);
        }

        return [
            'buildings' => $this->syncBuildings($buildings),
            'rooms'     => $this->syncRooms($rooms),
            'errors'    => [],
        ];
    }

    /**
     * @param iterable<MosesBuilding> $buildings
     * @return array{mapped: int, skipped: int, unmatched: array<int, array<string, mixed>>}
     */
    private function syncBuildings(iterable $buildings): array
    {
        $mapped = 0;
        $skipped = 0;
        $unmatched = [];

        foreach ($buildings as $building) {
            $external_id = (string) $building->id;
            $existing = ExternalIdMapping::findInternalId(ExternalIdMapping::TYPE_BUILDING, $external_id);
            if ($existing && isset($this->studip_buildings[$existing])) {
                $this->building_map[$external_id] = $existing;
                $skipped++;
                continue;
            }

            $match = $this->matchBuilding($building);
            if (!$match) {
                $unmatched[] = [
                    'moses_id' => $external_id,
                    'name'     => $building->name,
                    'eid'      => $building->eid,
                ];
                continue;
            }

            ExternalIdMapping::storeAliases(
                ExternalIdMapping::TYPE_BUILDING,
                $match['id'],
                $external_id,
                $building->eid ?? ''
            );

            $this->building_map[$external_id] = $match['id'];
            if ($building->eid) {
                $this->building_map[$building->eid] = $match['id'];
            }

            $mapped++;
        }

        return compact('mapped', 'skipped', 'unmatched');
    }

    /**
     * @param iterable<MosesRoom> $rooms
     * @return array{mapped: int, skipped: int, unmatched: array<int, array<string, mixed>>}
     */
    private function syncRooms(iterable $rooms): array
    {
        $mapped = 0;
        $skipped = 0;
        $unmatched = [];

        foreach ($rooms as $room) {
            $external_id = (string) $room->id;
            $existing = ExternalIdMapping::findInternalId(ExternalIdMapping::TYPE_ROOM, $external_id);
            if ($existing && isset($this->studip_rooms[$existing])) {
                $skipped++;
                continue;
            }

            $match = $this->matchRoom($room);
            if (!$match) {
                $unmatched[] = [
                    'moses_id'    => $external_id,
                    'name'        => $room->name,
                    'eid'         => $room->eid,
                    'gebaeudeId'  => $room->gebaeudeId,
                    'gebaeudeEid' => $room->gebaeudeEid,
                ];
                continue;
            }

            ExternalIdMapping::storeAliases(
                ExternalIdMapping::TYPE_ROOM,
                $match['id'],
                $external_id,
                $room->eid ?? ''
            );

            $mapped++;
        }

        return compact('mapped', 'skipped', 'unmatched');
    }

    /**
     * @return array{id: string, name: string}|null
     */
    private function matchBuilding(MosesBuilding $building): ?array
    {
        if ($building->eid && isset($this->studip_buildings[$building->eid])) {
            return $this->studip_buildings[$building->eid];
        }

        if (isset($this->studip_buildings[(string) $building->id])) {
            return $this->studip_buildings[(string) $building->id];
        }

        $needle = $this->normalizeName($building->name);
        foreach ($this->studip_buildings as $candidate) {
            if ($this->normalizeName($candidate['name']) === $needle) {
                return $candidate;
            }
            if ($this->containsNormalized($candidate['name'], $needle)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @return array{id: string, name: string}|null
     */
    private function matchRoom(MosesRoom $room): ?array
    {
        if ($room->eid && isset($this->studip_rooms[$room->eid])) {
            return $this->studip_rooms[$room->eid];
        }

        if (isset($this->studip_rooms[(string) $room->id])) {
            return $this->studip_rooms[(string) $room->id];
        }

        $building_ids = $this->resolveBuildingScope($room);
        $candidates = $this->filterRoomsByBuildings($building_ids);

        if ($exact = $this->findByName($candidates, $room->name)) {
            return $exact;
        }

        $normalized = $this->normalizeRoomName($room->name);
        if ($normalized && ($by_norm = $this->findByNormalizedName($candidates, $normalized))) {
            return $by_norm;
        }

        if ($room->anzahlPlaetze) {
            $seat_matches = array_values(array_filter(
                $candidates,
                fn (array $candidate): bool => (int) ($candidate['seats'] ?? 0) === (int) $room->anzahlPlaetze
            ));
            if (count($seat_matches) === 1) {
                return $seat_matches[0];
            }
        }

        if (count($building_ids) === 0) {
            return $this->findByName($this->studip_rooms, $room->name)
                ?? $this->findByNormalizedName($this->studip_rooms, $normalized);
        }

        return null;
    }

    /**
     * @return string[]
     */
    private function resolveBuildingScope(MosesRoom $room): array
    {
        $ids = [];

        if ($room->gebaeudeId) {
            $moses_building_id = (string) $room->gebaeudeId;
            if (isset($this->building_map[$moses_building_id])) {
                $ids[] = $this->building_map[$moses_building_id];
            }
        }

        if ($room->gebaeudeEid) {
            if (isset($this->studip_buildings[$room->gebaeudeEid])) {
                $ids[] = $room->gebaeudeEid;
            }
            $mapped = ExternalIdMapping::findInternalId(
                ExternalIdMapping::TYPE_BUILDING,
                $room->gebaeudeEid
            );
            if ($mapped) {
                $ids[] = $mapped;
            }
        }

        return array_values(array_unique(array_filter($ids)));
    }

    /**
     * @param string[] $building_ids
     * @return array<string, array{id: string, name: string, parent_id: string, building_name: string, seats: ?int}>
     */
    private function filterRoomsByBuildings(array $building_ids): array
    {
        if (!$building_ids) {
            return $this->studip_rooms;
        }

        return array_filter(
            $this->studip_rooms,
            fn (array $room): bool => in_array($room['parent_id'], $building_ids, true)
        );
    }

    /**
     * @param array<string, array{id: string, name: string}> $candidates
     * @return array{id: string, name: string}|null
     */
    private function findByName(array $candidates, string $name): ?array
    {
        foreach ($candidates as $candidate) {
            if ($candidate['name'] === $name) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @param array<string, array{id: string, name: string}> $candidates
     * @return array{id: string, name: string}|null
     */
    private function findByNormalizedName(array $candidates, ?string $normalized): ?array
    {
        if (!$normalized) {
            return null;
        }

        $matches = [];
        foreach ($candidates as $candidate) {
            if ($this->normalizeRoomName($candidate['name']) === $normalized) {
                $matches[] = $candidate;
            }
        }

        return count($matches) === 1 ? $matches[0] : null;
    }

    private function normalizeName(string $name): string
    {
        return mb_strtolower(trim($name));
    }

    private function containsNormalized(string $haystack, string $needle): bool
    {
        return str_contains($this->normalizeName($haystack), $needle);
    }

    private function normalizeRoomName(string $name): ?string
    {
        $name = trim($name);

        if (preg_match('/\b(\d{2}\.\d{3}(?:\/\d{2}\.\d{3})?)\b/u', $name, $matches)) {
            return $matches[1];
        }

        if (preg_match('/\b(\d{2}\.\d{3})\b/u', $name, $matches)) {
            return $matches[1];
        }

        return $this->normalizeName($name);
    }

    private function loadStudipResources(): void
    {
        if (class_exists(\Building::class) && class_exists(\Room::class)) {
            $this->loadStudipResourcesViaModels();

            return;
        }

        $this->loadStudipResourcesViaPdo();
    }

    private function loadStudipResourcesViaModels(): void
    {
        foreach (\Building::findAll() as $building) {
            $this->studip_buildings[$building->id] = [
                'id'   => $building->id,
                'name' => $building->name,
            ];
        }

        foreach (\Room::findAll() as $room) {
            $building = $room->building;
            $this->studip_rooms[$room->id] = [
                'id'            => $room->id,
                'name'          => $room->name,
                'parent_id'     => $room->parent_id,
                'building_name' => $building ? $building->name : '',
                'seats'         => is_numeric($room->seats ?? null) ? (int) $room->seats : null,
            ];
        }
    }

    private function loadStudipResourcesViaPdo(): void
    {
        $pdo = $this->createPdo();

        $buildings = $pdo->query(
            "SELECT r.id, r.name
             FROM resources r
             JOIN resource_categories rc ON r.category_id = rc.id
             WHERE rc.class_name = 'Building'"
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($buildings as $building) {
            $this->studip_buildings[$building['id']] = $building;
        }

        $stmt = $pdo->query(
            "SELECT r.id, r.name, r.parent_id, b.name AS building_name, seats.state AS seats
             FROM resources r
             JOIN resource_categories rc ON r.category_id = rc.id
             LEFT JOIN resources b ON r.parent_id = b.id
             LEFT JOIN resource_properties seats
               ON seats.resource_id = r.id
              AND seats.property_id = '44fd30e8811d0d962582fa1a9c452bdd'
             WHERE rc.class_name = 'Room' OR rc.class_name LIKE '%Room%'"
        );

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $room) {
            $this->studip_rooms[$room['id']] = [
                'id'            => $room['id'],
                'name'          => $room['name'],
                'parent_id'     => $room['parent_id'],
                'building_name' => $room['building_name'] ?? '',
                'seats'         => $room['seats'] !== null && $room['seats'] !== ''
                    ? (int) $room['seats']
                    : null,
            ];
        }
    }

    private function createPdo(): PDO
    {
        $host = getenv('DB_STUDIP_HOST') ?: 'localhost';
        $name = getenv('DB_STUDIP_DATABASE') ?: 'studip';
        $user = getenv('DB_STUDIP_USER') ?: 'studip';
        $pass = getenv('DB_STUDIP_PASSWORD') ?: 'StudIP_Test_2026!';

        return new PDO(
            "mysql:host={$host};dbname={$name};charset=utf8mb4",
            $user,
            $pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }
}
