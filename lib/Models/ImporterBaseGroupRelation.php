<?php
namespace MosesConnector\Models;

use RESTAPI\Consumer\Base;

/**
 * @property array                      $id
 * @property string                     $semester_id
 * @property int                        $group_id
 * @property string                     $range_id
 * @property string                     $range_type
 *
 * @property ImporterBaseGroup          $group
 * @property \Semester                  $semester
 *
 * @property \Statusgruppen|\CourseDate $range
 */
final class ImporterBaseGroupRelation extends \SimpleORMap
{
    protected static function configure($config = [])
    {
        $config['db_table'] = 'moses_base_group_relations';

        $config['belongs_to'] = [
            'group' => [
                'class_name'  => ImporterBaseGroup::class,
                'foreign_key' => 'group_id',
            ],
            'semester' => [
                'class_name'  => \Semester::class,
                'foreign_key' => 'semester_id',
            ],
        ];

        $config['additional_fields'] = [
            'range' => [
                'get' => function (ImporterBaseGroupRelation $relation) {
                    if ($relation->range_type === 'statusgroup') {
                        return \Statusgruppen::find($relation->range_id);
                    }
                    if ($relation->range_type === 'date') {
                        return \CourseDate::find($relation->range_id);
                    }

                    throw new \Exception("Invalid range type {$relation->range_type}");
                },
                'set' => function (ImporterBaseGroupRelation $relation, \SimpleORMap $value) {
                    $relation->range_id   = $value->id;
                    $relation->range_type = self::getRangeTypeForObject($value);
                }
            ],
        ];

        parent::configure($config);
    }

    public static function getRangeTypeForObject(\SimpleORMap $object): string
    {
        if ($object instanceof \CourseDate) {
            return 'date';
        }

        if ($object instanceof \Statusgruppen) {
            return 'statusgroup';
        }

        throw new \Exception('Invalid range type ' . get_class($object));
    }
}
