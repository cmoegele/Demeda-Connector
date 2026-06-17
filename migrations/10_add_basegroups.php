<?php
return new class extends Migration
{
    protected function up()
    {
        $query = "CREATE TABLE IF NOT EXISTS `moses_basegroups` (
                    `basegroup_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `semester_id` CHAR(32) COLLATE `latin1_bin` NOT NULL,
                    `name` VARCHAR(256),
                    `mkdate` INT(11) UNSIGNED NOT NULL,
                    `chdate` INT(11) UNSIGNED NOT NULL,
                    PRIMARY KEY (`basegroup_id`),
                    INDEX `semester_id` (`semester_id`)
                  )";
        DBManager::get()->exec($query);

        $query = "CREATE TABLE IF NOT EXISTS `moses_basegroup_users` (
                    `basegroup_id` INT(11) UNSIGNED NOT NULL,
                    `user_id` CHAR(32) COLLATE `latin1_bin` NOT NULL,
                    `mkdate` INT(11) UNSIGNED NOT NULL,
                    PRIMARY KEY (`basegroup_id`, `user_id`)    
                  )";
        DBManager::get()->exec($query);
    }

    protected function down()
    {
        $query = "DROP TABLE IF EXISTS `moses_basegroup_users`;";
        DBManager::get()->exec($query);

        $query = "DROP TABLE IF EXISTS `moses_basegroups`;";
        DBManager::get()->exec($query);

        parent::down();
    }
};
