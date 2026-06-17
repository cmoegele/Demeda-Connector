<?php
namespace MosesConnector\Models;

/**
 * @property array $id
 * @property string $semester_id
 * @property int $group_id
 * @property string $name
 * @property int $fach_semester
 *
 * @property \Semester $semester
 */
final class ImporterBaseGroup extends \SimpleORMap
{
    protected static function configure($config = [])
    {
        $config['db_table'] = 'moses_base_groups';

        $config['belongs_to'] = [
            'semester' => [
                'class_name'  => \Semester::class,
                'foreign_key' => 'semester_id',
            ]
        ];

        parent::configure($config);
    }
}
