<?php
namespace MosesConnector;

class User extends \SimpleORMap
{
    protected static function configure($config = [])
    {
        $config['db_table'] = 'moses_users';

        $config['has_many']['tokens'] = [
            'class_name'        => AuthToken::class,
            'assoc_foreign_key' => 'user_id',
            'on_delete'         => 'delete',
        ];

        parent::configure($config);
    }
}
