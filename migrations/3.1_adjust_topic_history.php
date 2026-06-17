<?php
final class AdjustTopicHistory extends Migration
{
    protected function up()
    {
        $query = "SELECT `previous_id`
                  FROM `moses_topic_history`
                  GROUP BY `previous_id`
                  HAVING COUNT(*) > 1";
        $ids = DBManager::get()->fetchFirst($query);

        foreach ($ids as $id) {
            $this->correctHistoryForTopicId($id);
        }
    }

    private function correctHistoryForTopicId(string $previous_id): void
    {
        $topics = [];

        $query = "SELECT `topic_id`, `semester_id`
                  FROM `moses_topic_history`
                  JOIN `themen` ON `topic_id` = `issue_id`
                  JOIN `seminare` USING (`seminar_id`)
                  JOIN `semester_courses` ON `Seminar_id` = `course_id`
                  JOIN `semester_data` USING (`semester_id`)
                  WHERE `previous_id` = ?
                  ORDER BY `semester_data`.`beginn`";
        DBManager::get()->fetchAll(
            $query,
            [$previous_id],
            function ($row) use (&$topics) {
                if (isset($topics[$row['semester_id']])) {
                    throw new Exception('Duplicate');
                }
                $topics[$row['semester_id']] = $row['topic_id'];
            }
        );

        DBManager::get()->execute(
            "DELETE FROM `moses_topic_history` WHERE `previous_id` = ?",
            [$previous_id]
        );

        $query = "INSERT IGNORE INTO `moses_topic_history` (`topic_id`, `previous_id`)
                  VALUES (?, ?)";

        foreach ($topics as $topic_id) {
            DBManager::get()->execute($query, [$topic_id, $previous_id]);
            $previous_id = $topic_id;
        }
    }
}
