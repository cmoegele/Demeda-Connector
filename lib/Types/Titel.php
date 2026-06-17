<?php
namespace MosesConnector\Types;

class Titel extends \MosesConnector\ConfiguredType
{
    public function __invoke(): array
    {
        $condition = "JOIN user_inst AS ui USING (user_id)
                      JOIN user_info AS uinf USING (user_id)
                      JOIN Institute AS i USING (Institut_id)
                      WHERE perms = 'dozent'
                        AND IFNULL(uinf.title_front, '') != ''
                        AND (
                            ui.Institut_id IN (:institute_ids)
                            OR i.fakultaets_id IN (:institute_ids)
                        )";

        $output = [];
        \User::findEachBySQL(
            function (\User $user) use (&$output) {
                $id = self::idFrom($user->title_front);
                if (isset($output[$id])) {
                    return;
                }

                $output[$id] = $user->title_front;
            },
            $condition,
            [':institute_ids' => $this->institutes]
        );

        return array_map(function ($id, $name) {
            return compact('id', 'name');
        }, array_keys($output), array_values($output));
    }

    public static function idFrom($what)
    {
        return $what ? md5($what) : null;
    }
}
