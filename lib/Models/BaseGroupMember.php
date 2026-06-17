<?php
namespace MosesConnector\Models;

use Avatar;

/**
 * @property array $id
 * @property int $basegroup_id
 * @property string $user_id
 * @property int $mkdate
 *
 * @property BaseGroup $group
 * @property \User $user
 */
final class BaseGroupMember extends \SimpleORMap implements \JsonSerializable
{
    protected static function configure($config = [])
    {
        $config['db_table'] = 'moses_basegroup_users';

        $config['belongs_to'] = [
            'group' => [
                'class_name'  => BaseGroup::class,
                'foreing_key' => 'basegroup_id',
            ],
            'user' => [
                'class_name'  => \User::class,
                'foreign_key' => 'user_id',
            ],
        ];

        parent::configure($config);
    }

    public function jsonSerialize()
    {
        return [
            'group_id' => $this->basegroup_id,
            'user_id'  => $this->user_id,
            'user' => [
                'id'         => $this->user_id,
                'first_name' => $this->user->vorname,
                'last_name'  => $this->user->nachname,
                'username'   => $this->user->username,
                'avatar'     => Avatar::getAvatar($this->user_id)->getURL(Avatar::NORMAL),
            ]
        ];
    }
}
