<?php
namespace MosesConnector\Types\Traits;

// TODO: Implement for 4.6

trait GebaeudeTrait
{
    use ResourcesTrait;

    public function getBuildings(array $room_ids): array
    {
        $query = "SELECT DISTINCT
                    r1.`id`,
                    r1.`name`,
                    CONCAT(r1.`name`, ' - ', r1.`description`) AS langname,
                    'uol' AS campusId
                  FROM `resources` AS r0
                  JOIN `resources` AS r1
                    ON r0.`parent_id` = r1.`id`
                  WHERE r0.`id` IN (:room_ids)
                    AND r0.`level` = 2";
        return \DBManager::get()->fetchAll(
            $query,
            [':room_ids' => $room_ids],
            function ($building) {
                $building['langname'] = rtrim($building['langname'], ' -');
                self::addPropertyIfPresent($building, 'adresse', 'address');
                self::addPropertyIfPresent($building, 'url', 'Lageplan');
                return $building;
            }
        );
    }
}
