<?php
namespace MosesConnector\Types\Traits;

trait PersonTrait
{
    public function getStudents(Callable $callback): array
    {
        $condition = "JOIN `user_studiengang` AS us USING (`user_id`)
                      WHERE `auth_user_md5`.`perms` = 'tutor'
                        AND `auth_user_md5`.`Vorname` IS NOT NULL
                        AND `auth_user_md5`.`Nachname` IS NOT NULL
                        AND `auth_user_md5`.`Email` IS NOT NULL
                        AND `auth_user_md5`.`locked` = 0
                        AND `auth_user_md5`.`auth_plugin` = 'cas'
                        AND us.`fach_id` = :subject_id
                        AND us.`abschluss_id` = :degree_id
                      GROUP BY `auth_user_md5`.`user_id`";
        $result = \User::findAndMapBySQL($callback, $condition, [
            ':subject_id' => $this->subject_id,
            ':degree_id'  => $this->degree_id,
        ]);

        return array_filter($result, function (?array $value): bool {
            return $value !== null;
        });
    }

}
