<?php
namespace MosesConnector;

class AuthToken extends \SimpleORMap
{
    protected static function configure($config = [])
    {
        $config['db_table'] = 'moses_auth_tokens';

        $config['belongs_to']['user'] = [
            'class_name'  => User::class,
            'foreign_key' => 'user_id',
        ];

        parent::configure($config);
    }
}
