<?php
final class SetupTopicHistory extends Migration
{
    public function up()
    {
        $query = "CREATE TABLE IF NOT EXISTS `moses_topic_history` (
                      `topic_id` CHAR(32) CHARACTER SET latin1 COLLATE latin1_bin NOT NULL,
                      `previous_id` CHAR(32) CHARACTER SET latin1 COLLATE latin1_bin NOT NULL,
                      PRIMARY KEY (`topic_id`)
                  )";
        DBManager::get()->exec($query);
    }

    public function down()
    {
        $query = "DROP TABLE IF EXISTS `moses_topic_history`";
        DBManager::get()->exec($query);
    }
}
