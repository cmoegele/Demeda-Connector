<?php
namespace MosesConnector\Types\Traits;

use Closure;
use DBManager;

trait ResourcesTrait
{
    public static function getPropertyIdByName(string $property_name): string
    {
        $query = "SELECT `property_id`
                  FROM `resource_property_definitions`
                  WHERE `name` = :property_name";
        return DBManager::get()->fetchColumn($query, [':property_name' => $property_name]);
    }

    public static function getPropertyValue(
        string $resource_id,
        string $property_name
    ): string {
        $query = "SELECT `state`
                  FROM `resource_properties`
                  JOIN `resource_property_definitions` USING (`property_id`)
                  WHERE `resource_id` = :resource_id
                    AND `name` = :property_name";
        return DBManager::get()->fetchColumn($query, [
            ':resource_id'   => $resource_id,
            ':property_name' => $property_name,
        ]);
    }

    public static function addPropertyIfPresent(
        array &$resource,
        string $key,
        string $property_name,
        ?Closure $modifier = null
    ): void {
        $value = self::getPropertyValue($resource['id'], $property_name);
        if (!$value) {
            return;
        }

        if ($modifier) {
            $value = $modifier($value);
        }

        $resource[$key] = $value;
    }

    public static function getIdForResourceAndPropertyState(
        string $resource_id,
        string $property_name
    ): ?string {
        $id    = self::getPropertyIdByName($property_name);
        $state = self::getPropertyValue($resource_id, $property_name);
        return $state ? self::hashIdAndState($id, $state) : null;
    }

    public static function hashIdAndState(string $id, string $state): string
    {
        return md5("{$id}|{$state}");
    }

    public static function getAusstattungen(): array
    {
        return [
            'Art der Bestuhlung',
            'has_loudspeakers',
            'Beamer',
            'behindertengerecht',
            'Bodenbelag',
            'Internet',
            'Tafel',
            'Tafelgröße (Breite x Höhe)',
            'has_overhead_projector',
            'has_projector',
            'has_loudspeakers',
            'has_computer',
            'is_dimmable',
        ];
    }
}
