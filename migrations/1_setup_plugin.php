<?php
class SetupPlugin extends Migration
{
    public function description()
    {
        return 'Initialites the plugin';
    }

    public function up()
    {
        $query = "CREATE TABLE IF NOT EXISTS `moses_users` (
                    `user_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `username` VARCHAR(128) CHARACTER SET latin1 COLLATE latin1_bin NOT NULL,
                    `password` VARCHAR(128) NOT NULL,
                    `blocked` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                    `mkdate` INT(11) UNSIGNED NOT NULL,
                    PRIMARY KEY (`user_id`)
                  )";
        DBManager::get()->exec($query);

        $query = "CREATE TABLE IF NOT EXISTS `moses_auth_tokens` (
                    `token_id` CHAR(32) CHARACTER SET latin1 COLLATE latin1_bin NOT NULL,
                    `user_id` INT(11) UNSIGNED NOT NULL,
                    `expires` INT(11) UNSIGNED NOT NULL,
                    `mkdate` INT(11) UNSIGNED NOT NULL,
                    PRIMARY KEY (`token_id`),
                    KEY `user_id` (`user_id`)
                  )";
        DBManager::get()->exec($query);
    }

    public function down()
    {
        $query = "DROP TABLE IF EXISTS `moses_auth_tokens`";
        DBManager::get()->exec($query);

        $query = "DROP TABLE IF EXISTS `moses_users`";
        DBManager::get()->exec($query);
    }
}
