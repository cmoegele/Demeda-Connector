<?php
namespace MosesConnector\Types\Traits;

trait RaumausstattungTrait
{
    use ResourcesTrait;

    public function getEquipments(array $room_ids): array
    {
        $query = "SELECT DISTINCT `property_id`, `display_name`, `state`
                  FROM `resource_properties`
                  JOIN `resource_property_definitions` USING (`property_id`)
                  WHERE `resource_id` IN (:room_ids)
                    AND `name` IN (:property_names)
                    AND LENGTH(TRIM(`state`)) > 0";
        return \DBManager::get()->fetchAll($query, [
            ':room_ids'       => $room_ids,
            ':property_names' => self::getAusstattungen(),
        ], function ($data) {
            return [
                'id'   => self::hashIdAndState($data['property_id'], $data['state']),
                'name' => "{$data['display_name']}: {$data['state']}",
            ];
        });
    }
}
