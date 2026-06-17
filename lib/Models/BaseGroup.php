<?php
namespace MosesConnector\Models;

/**
 * @property int $id
 * @property int $basegroup_id
 * @property string $semester_id
 * @property string $name
 * @property int $mkdate
 * @property int $chdate
 *
 * @property \Semester $semester
 * @property BaseGroupMember[]|\SimpleORMapCollection $members
 */
final class BaseGroup extends \SimpleORMap implements \JsonSerializable
{
    protected static function configure($config = [])
    {
        $config['db_table'] = 'moses_basegroups';

        $config['belongs_to'] = [
            'semester' => [
                'class_name'  => \Semester::class,
                'foreign_key' => 'semester_id',
            ],
        ];

        $config['has_many'] = [
            'members' => [
                'class_name'        => BaseGroupMember::class,
                'assoc_foreign_key' => 'basegroup_id',
                'on_delete'         => 'delete',
            ]
        ];

        parent::configure($config);
    }

    public function jsonSerialize()
    {
        return [
            'id'      => $this->id,
            'name'    => $this->name,
            'members' => $this->members->getArrayCopy(),
        ];
    }
}
