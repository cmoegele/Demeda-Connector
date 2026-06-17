<?php
namespace MosesConnector;

use Config;
use Exception;
use MosesConnector\Moses\Building as MosesBuilding;
use MosesConnector\Moses\Room as MosesRoom;

final class ResourceImporter
{
    private MosesAPI $api;

    /**
     * @var int[]
     */
    private array $imported = [
        'buildings' => 0,
        'rooms'     => 0,
    ];

    /**
     * @var string[]
     */
    private array $errors = [];

    /**
     * Moses-ID => Stud.IP-Ressourcen-ID
     *
     * @var array<string, string>
     */
    private array $building_map = [];

    /**
     * Moses-ID => Stud.IP-Ressourcen-ID
     *
     * @var array<string, string>
     */
    private array $room_map = [];

    public function __construct(MosesAPI $api)
    {
        $this->api = $api;
    }

    public function getImported(string $type): int
    {
        if (!isset($this->imported[$type])) {
            throw new Exception("Unknown type {$type}");
        }

        return $this->imported[$type];
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getBuildingMap(): array
    {
        return $this->building_map;
    }

    public function getRoomMap(): array
    {
        return $this->room_map;
    }

    public function importBuildings(): void
    {
        foreach ($this->api->fetchBuildings() as $building) {
            $this->importBuilding($building);
        }
    }

    public function importRooms(): void
    {
        foreach ($this->api->fetchRooms() as $room) {
            $this->importRoom($room);
        }
    }

    private function importBuilding(MosesBuilding $building): void
    {
        $external_id = (string) $building->id;
        $payload     = $this->mapBuildingPayload($building);

        if (class_exists(\MosesImport\ImportService::class)) {
            $result = (new \MosesImport\ImportService(\User::findCurrent()))->importBuilding($payload);
            $this->mergeServiceResult($result, 'buildings', $external_id);

            return;
        }

        $this->importBuildingFallback($building, $payload, $external_id);
    }

    private function importRoom(MosesRoom $room): void
    {
        $external_id = (string) $room->id;
        $payload     = $this->mapRoomPayload($room);

        if (class_exists(\MosesImport\ImportService::class)) {
            $result = (new \MosesImport\ImportService(\User::findCurrent()))->importRoom($payload);
            $this->mergeServiceResult($result, 'rooms', $external_id);

            return;
        }

        $this->importRoomFallback($room, $payload, $external_id);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function importBuildingFallback(
        MosesBuilding $building,
        array $payload,
        string $external_id
    ): void {
        $studip_id = $this->resolveExistingResourceId($building->eid, $external_id, 'building');
        $resource  = $studip_id ? \Building::find($studip_id) : null;
        $created   = false;

        if (!$resource) {
            $category = \ResourceCategory::findByClass_name('Building')[0] ?? null;
            if (!$category) {
                $this->addError('Keine Gebäudekategorie konfiguriert (Moses-ID %s).', $external_id);
                return;
            }

            $parent = $this->resolveLocationParent();
            if (!$parent) {
                $this->addError('Kein Standort für Gebäude %s konfiguriert.', $external_id);
                return;
            }

            $resource              = new \Building();
            $resource->category_id = $category->id;
            $resource->parent_id   = $parent->id;
            $created               = true;
        }

        $resource->name        = $payload['name'];
        $resource->description = $payload['description'] ?? '';

        if (!$resource->store()) {
            $this->addError('Gebäude %s konnte nicht gespeichert werden.', $external_id);
            return;
        }

        $this->setBuildingProperties($resource, $payload);
        $this->storeExternalMapping('building', $external_id, $resource->id);
        $this->building_map[$external_id] = $resource->id;
        $this->imported['buildings'] += $created ? 1 : 0;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function importRoomFallback(
        MosesRoom $room,
        array $payload,
        string $external_id
    ): void {
        $building = $this->resolveBuildingForRoom($room, $payload);
        if (!$building) {
            $this->addError(
                'Gebäude für Raum %s (lv: %s) nicht gefunden.',
                $external_id,
                $room->name
            );
            return;
        }

        $studip_id = $this->resolveExistingResourceId($room->eid, $external_id, 'room');
        $resource  = $studip_id ? \Room::find($studip_id) : null;
        $created   = false;

        if (!$resource) {
            $category = $this->resolveRoomCategory($room);
            if (!$category) {
                $this->addError('Keine Raumkategorie konfiguriert (Moses-ID %s).', $external_id);
                return;
            }

            $resource              = new \Room();
            $resource->category_id = $category->id;
            $resource->parent_id   = $building->id;
            $created               = true;
        } elseif ($resource->parent_id !== $building->id) {
            $resource->parent_id = $building->id;
        }

        $resource->name        = $payload['name'];
        $resource->description = $payload['description'] ?? '';
        $resource->seats       = max(0, (int) ($payload['seats'] ?? 0));
        $resource->room_type   = (string) ($payload['room_type'] ?? '');
        $resource->booking_plan_is_public = !empty($payload['booking_plan_is_public']) ? '1' : '0';

        if (!$resource->store()) {
            $this->addError('Raum %s konnte nicht gespeichert werden.', $external_id);
            return;
        }

        $this->setRoomProperties($resource, $room);
        $this->storeExternalMapping('room', $external_id, $resource->id);
        $this->room_map[$external_id] = $resource->id;
        $this->registerImportedRoom($resource->id);
        $this->imported['rooms'] += $created ? 1 : 0;
    }

    /**
     * @param array<string, mixed> $result
     */
    private function mergeServiceResult(array $result, string $type, string $external_id): void
    {
        $this->imported[$type] += (int) ($result['created'] ?? 0);

        foreach ($result['errors'] ?? [] as $error) {
            $this->errors[] = $error;
        }

        foreach ($result['entities'] ?? [] as $entity) {
            if (($entity['external_id'] ?? '') !== $external_id) {
                continue;
            }

            $internal_id = $entity['internal_id'] ?? null;
            if (!$internal_id) {
                continue;
            }

            if ($type === 'buildings') {
                $this->building_map[$external_id] = $internal_id;
            } else {
                $this->room_map[$external_id] = $internal_id;
                $this->registerImportedRoom($internal_id);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function mapBuildingPayload(MosesBuilding $building): array
    {
        return array_filter([
            'external_id'          => (string) $building->id,
            'name'                 => $building->name,
            'description'          => $building->langname,
            'address'              => $building->adresse,
            'location_external_id' => $building->campusEid ?: ($building->campusId ? (string) $building->campusId : null),
        ], static fn ($value) => $value !== null && $value !== '');
    }

    /**
     * @return array<string, mixed>
     */
    private function mapRoomPayload(MosesRoom $room): array
    {
        $building_external_id = $this->resolveBuildingExternalId($room);

        return array_filter([
            'external_id'            => (string) $room->id,
            'building_external_id'   => $building_external_id,
            'building_id'            => $room->gebaeudeEid ?: $this->building_map[$building_external_id] ?? null,
            'name'                   => $room->name,
            'description'            => $room->langname,
            'seats'                  => $room->anzahlPlaetze,
            'room_type'              => $room->raumtypEid ?: ($room->raumtypId ? (string) $room->raumtypId : null),
            'booking_plan_is_public' => false,
        ], static fn ($value) => $value !== null && $value !== '');
    }

    private function resolveBuildingExternalId(MosesRoom $room): ?string
    {
        if ($room->gebaeudeId) {
            return (string) $room->gebaeudeId;
        }

        if ($room->gebaeudeEid) {
            foreach ($this->building_map as $moses_id => $studip_id) {
                if ($studip_id === $room->gebaeudeEid) {
                    return $moses_id;
                }
            }

            return $room->gebaeudeEid;
        }

        return null;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function resolveBuildingForRoom(MosesRoom $room, array $payload): ?\Building
    {
        if (!empty($payload['building_id']) && ($building = \Building::find($payload['building_id']))) {
            return $building;
        }

        $building_external_id = $payload['building_external_id'] ?? null;
        if ($building_external_id && isset($this->building_map[$building_external_id])) {
            return \Building::find($this->building_map[$building_external_id]);
        }

        if ($room->gebaeudeEid && ($building = \Building::find($room->gebaeudeEid))) {
            return $building;
        }

        if ($building_external_id) {
            $internal_id = $this->findMappedInternalId('building', (string) $building_external_id);
            if ($internal_id && ($building = \Building::find($internal_id))) {
                return $building;
            }
        }

        return null;
    }

    private function resolveExistingResourceId(
        ?string $eid,
        string $external_id,
        string $entity_type
    ): ?string {
        if ($eid && \Resource::exists($eid)) {
            return $eid;
        }

        return $this->findMappedInternalId($entity_type, $external_id);
    }

    private function findMappedInternalId(string $entity_type, string $external_id): ?string
    {
        return ExternalIdMapping::findInternalId($entity_type, $external_id);
    }

    private function storeExternalMapping(string $entity_type, string $external_id, string $internal_id): void
    {
        ExternalIdMapping::store($entity_type, $external_id, $internal_id);
    }

    private function resolveLocationParent(): ?\Resource
    {
        $location_id = Config::get()->getValue('MOSES_LOCATION_ID');
        if ($location_id && ($location = \Location::find($location_id))) {
            return $location;
        }

        $locations = \Location::findAll();

        return $locations[0] ?? null;
    }

    private function resolveRoomCategory(MosesRoom $room): ?\ResourceCategory
    {
        $category_id = $room->raumtypEid ?: ($room->raumtypId ? (string) $room->raumtypId : null);
        if ($category_id && ($category = \ResourceCategory::find($category_id))) {
            $class = \ResourceCategory::getClassNameById($category->id);
            if ($class === 'Room' || is_subclass_of($class, 'Room')) {
                return $category;
            }
        }

        $categories = \ResourceCategory::findBySql(
            "class_name = 'Room' OR class_name LIKE '%Room%' ORDER BY name ASC"
        );

        foreach ($categories as $category) {
            $class = \ResourceCategory::getClassNameById($category->id);
            if ($class === 'Room' || is_subclass_of($class, 'Room')) {
                return $category;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function setBuildingProperties(\Building $building, array $payload): void
    {
        try {
            if (array_key_exists('address', $payload)) {
                $building->address = (string) $payload['address'];
            }
        } catch (Exception) {
            // optionale Eigenschaften ignorieren
        }
    }

    private function setRoomProperties(\Room $room, MosesRoom $source): void
    {
        try {
            if ($source->groesse) {
                $room->setProperty('Raumgröße (m²)', (string) $source->groesse);
            }
            if ($source->url) {
                $room->setProperty('Lageplan', $source->url);
            }
            if ($source->stockwerk) {
                $room->setProperty('Stockwerk', $source->stockwerk);
            }
            if ($source->hinweise) {
                $room->setProperty('Hinweise', $source->hinweise);
            }
        } catch (Exception) {
            // optionale Eigenschaften ignorieren
        }
    }

    private function registerImportedRoom(string $room_id): void
    {
        $rooms = Config::get()->getValue('MOSES_ROOMS') ?: [];
        if (in_array($room_id, $rooms, true)) {
            return;
        }

        $rooms[] = $room_id;
        Config::get()->store('MOSES_ROOMS', $rooms);
    }

    private function addError(string $error, string ...$variables): void
    {
        $this->errors[] = vsprintf($error, $variables);
    }
}
