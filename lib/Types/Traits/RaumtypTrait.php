<?php
namespace MosesConnector\Types\Traits;

trait RaumtypTrait
{
    use ResourcesTrait;

    public function getRoomTypeInfo(array $room_ids)
    {
        $query = "SELECT DISTINCT rc.`id` AS id, rc.`name`
                  FROM `resources` AS r
                  JOIN `resource_categories` AS rc
                    ON r.`category_id` = rc.`id`
                  WHERE r.`id` IN (:room_ids)";
        return \DBManager::get()->fetchAll($query, [':room_ids' => $room_ids]);
    }
}
