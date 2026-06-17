<?php
namespace MosesConnector\Types\Traits;

// TODO: Implement for 4.6

trait RaumTrait
{
    use ResourcesTrait;

    public function getRooms($room_ids)
    {
        $query = "SELECT `id`,
                         `name`,
                         `name` AS langname,
                         `category_id` AS raumtypId,
                         `parent_id` AS gebaeudeId
                  FROM `resources`
                  WHERE `id` IN (:resource_ids)";
        return \DBManager::get()->fetchAll(
            $query,
            [':resource_ids' => $room_ids],
            function ($room) {
                self::addPropertyIfPresent($room, 'anzahlPlaetze','seats');
                self::addPropertyIfPresent($room, 'klausurplaetzeWeit','seats', function ($value) {
                    return floor($value / 6);
                });
                self::addPropertyIfPresent($room, 'klausurplaetzeEng','seats', function ($value) {
                    return floor($value / 3);
                });

                $room['zentralverwaltet'] = false;
                $room['organisationseinheitId'] = $this->organisational_units;

                $room['ausstattungId'] = array_filter(array_map(
                    function ($property_name) use ($room) {
                        return self::getIdForResourceAndPropertyState($room['id'], $property_name);
                    },
                    self::getAusstattungen()
                ));

                self::addPropertyIfPresent($room, 'url','Lageplan');
                self::addPropertyIfPresent($room, 'groesse','Raumgröße (m²)', function ($value) {
                    return (float) str_replace(',', '.', $value);
                });

                return $room;
            }
        );
    }
}
