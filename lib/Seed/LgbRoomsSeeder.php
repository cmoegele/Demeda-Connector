<?php
namespace MosesConnector\Seed;

use Building;
use Config;
use Exception;
use MosesConnector\ExternalIdMapping;
use ResourceCategory;
use Room;

/**
 * Legt exemplarische Räume im Lehrgebäude (LGB) an.
 */
final class LgbRoomsSeeder
{
  private const BUILDING_NAMES = ['Lehrgebäude', 'LGB'];

  /**
   * @return array<int, array{name: string, seats: int, exam_wide: int, exam_narrow: int, external_id: string}>
   */
  public static function getRoomDefinitions(): array
  {
    return [
      [
        'name'         => 'großer Hörsaal LGB',
        'seats'        => 190,
        'exam_wide'    => 112,
        'exam_narrow'  => 56,
        'external_id'  => 'lgb-grosser-hoersaal',
      ],
      [
        'name'         => 'Hörsaal 3 LGB (01.026/01.027)',
        'seats'        => 85,
        'exam_wide'    => 28,
        'exam_narrow'  => 13,
        'external_id'  => 'lgb-hoersaal-3',
      ],
      [
        'name'         => 'Hörsaal 4 LGB (01.029/01.030)',
        'seats'        => 85,
        'exam_wide'    => 28,
        'exam_narrow'  => 13,
        'external_id'  => 'lgb-hoersaal-4',
      ],
      ['name' => '01.001', 'seats' => 12, 'exam_wide' => 6,  'exam_narrow' => 3, 'external_id' => 'lgb-01.001'],
      ['name' => '01.002', 'seats' => 12, 'exam_wide' => 6,  'exam_narrow' => 3, 'external_id' => 'lgb-01.002'],
      ['name' => '01.003', 'seats' => 12, 'exam_wide' => 4,  'exam_narrow' => 2, 'external_id' => 'lgb-01.003'],
      ['name' => '01.004', 'seats' => 12, 'exam_wide' => 6,  'exam_narrow' => 3, 'external_id' => 'lgb-01.004'],
      ['name' => '01.005', 'seats' => 12, 'exam_wide' => 6,  'exam_narrow' => 3, 'external_id' => 'lgb-01.005'],
      ['name' => '01.006', 'seats' => 12, 'exam_wide' => 6,  'exam_narrow' => 3, 'external_id' => 'lgb-01.006'],
      ['name' => '01.007', 'seats' => 12, 'exam_wide' => 6,  'exam_narrow' => 3, 'external_id' => 'lgb-01.007'],
      ['name' => '01.008', 'seats' => 12, 'exam_wide' => 4,  'exam_narrow' => 2, 'external_id' => 'lgb-01.008'],
      ['name' => '01.010', 'seats' => 12, 'exam_wide' => 6,  'exam_narrow' => 3, 'external_id' => 'lgb-01.010'],
      ['name' => '01.011', 'seats' => 12, 'exam_wide' => 6,  'exam_narrow' => 3, 'external_id' => 'lgb-01.011'],
      ['name' => '01.014', 'seats' => 12, 'exam_wide' => 6,  'exam_narrow' => 3, 'external_id' => 'lgb-01.014'],
      ['name' => '01.015', 'seats' => 13, 'exam_wide' => 4,  'exam_narrow' => 2, 'external_id' => 'lgb-01.015'],
      ['name' => '01.016', 'seats' => 13, 'exam_wide' => 4,  'exam_narrow' => 2, 'external_id' => 'lgb-01.016'],
    ];
  }

  /**
   * @return array{created: int, skipped: int, errors: string[], building: ?Building, rooms: string[]}
   */
  public function seed(): array
  {
    $result = [
      'created'  => 0,
      'skipped'  => 0,
      'errors'   => [],
      'building' => null,
      'rooms'    => [],
    ];

    try {
      $building = $this->findBuilding();
    } catch (Exception $e) {
      $result['errors'][] = $e->getMessage();

      return $result;
    }

    $result['building'] = $building;
    $category = $this->resolveRoomCategory();
    if (!$category) {
      $result['errors'][] = _('Keine Raumkategorie in Stud.IP konfiguriert.');

      return $result;
    }

    $existing_names = array_map(
      static fn (Room $room): string => $room->name,
      $building->findRooms()
    );

    foreach (self::getRoomDefinitions() as $definition) {
      if (in_array($definition['name'], $existing_names, true)) {
        $result['skipped'] += 1;
        continue;
      }

      try {
        $room = $this->createRoom($building, $category, $definition);
        $result['created'] += 1;
        $result['rooms'][] = $room->name;
        $this->registerRoom($room->id);
        $this->storeExternalMapping($definition['external_id'], $room->id);
      } catch (Exception $e) {
        $result['errors'][] = sprintf(
          '%s: %s',
          $definition['name'],
          $e->getMessage()
        );
      }
    }

    return $result;
  }

  private function findBuilding(): Building
  {
    foreach (Building::findAll() as $building) {
      foreach (self::BUILDING_NAMES as $needle) {
        if (stripos($building->name, $needle) !== false) {
          return $building;
        }
      }
    }

    throw new Exception(
      _('Gebäude „Lehrgebäude“ / LGB nicht gefunden. Bitte zuerst das Gebäude unter Medizin Hauptcampus anlegen.')
    );
  }

  private function resolveRoomCategory(): ?ResourceCategory
  {
    $categories = ResourceCategory::findBySql(
      "class_name = 'Room' OR class_name LIKE '%Room%' ORDER BY name ASC"
    );

    foreach ($categories as $category) {
      $class = ResourceCategory::getClassNameById($category->id);
      if ($class === 'Room' || is_subclass_of($class, 'Room')) {
        return $category;
      }
    }

    return null;
  }

  /**
   * @param array{name: string, seats: int, exam_wide: int, exam_narrow: int, external_id: string} $definition
   */
  private function createRoom(Building $building, ResourceCategory $category, array $definition): Room
  {
    $room              = new Room();
    $room->category_id = $category->id;
    $room->parent_id   = $building->id;
    $room->name        = $definition['name'];
    $room->description = sprintf('Lehrgebäude – %s', $definition['name']);
    $room->seats       = $definition['seats'];
    $room->room_type   = '';
    $room->booking_plan_is_public = '1';

    if (!$room->store()) {
      throw new Exception(_('Speichern fehlgeschlagen.'));
    }

    $this->setOptionalProperty($room, 'klausurplaetzeWeit', (string) $definition['exam_wide']);
    $this->setOptionalProperty($room, 'klausurplaetzeEng', (string) $definition['exam_narrow']);

    return $room;
  }

  private function setOptionalProperty(Room $room, string $property_name, string $value): void
  {
    try {
      $room->setProperty($property_name, $value);
    } catch (Exception) {
      // Eigenschaft ist installationsabhängig
    }
  }

  private function registerRoom(string $room_id): void
  {
    $rooms = Config::get()->getValue('MOSES_ROOMS') ?: [];
    if (in_array($room_id, $rooms, true)) {
      return;
    }

    $rooms[] = $room_id;
    Config::get()->store('MOSES_ROOMS', $rooms);
  }

    private function storeExternalMapping(string $external_id, string $internal_id): void
    {
        ExternalIdMapping::store('room', $external_id, $internal_id);
    }
}
