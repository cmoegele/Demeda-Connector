<?php
final class SetupBaseGroups extends Migration
{
    protected function up()
    {
        $query = "CREATE TABLE IF NOT EXISTS `moses_base_groups` (
                    `semester_id` CHAR(32) COLLATE latin1_bin NOT NULL,
                    `group_id` INT(11) UNSIGNED NOT NULL,
                    `name` VARCHAR(256) NOT NULL,
                    `fach_semester` TINYINT(2) UNSIGNED NOT NULL,
                    PRIMARY KEY (`semester_id`, `group_id`)
                  )";
        DBManager::get()->exec($query);

        $query = "CREATE TABLE IF NOT EXISTS `moses_base_group_relations` (
                    `semester_id` CHAR(32) COLLATE latin1_bin NOT NULL,
                    `group_id` INT(11) UNSIGNED NOT NULL,
                    `range_id` CHAR(32) COLLATE latin1_bin NOT NULL,
                    `range_type` ENUM('statusgroup', 'date') COLLATE latin1_bin NOT NULL,
                    PRIMARY KEY (`semester_id`, `group_id`, `range_id`, `range_type`)
                  )";
        DBManager::get()->exec($query);
    }

    protected function down()
    {
        $query = "DROP TABLE IF EXISTS `moses_base_group_relations`";
        DBManager::get()->exec($query);

        $query = "DROP TABLE IF EXISTS `moses_base_groups`";
        DBManager::get()->exec($query);
    }
}
