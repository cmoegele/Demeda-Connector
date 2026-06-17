<?php
namespace MosesConnector\Types;

use MosesConnector\Types\Traits\PersonTrait;

class Person extends \MosesConnector\ConfiguredType
{
    use PersonTrait;

    public function __invoke(): array
    {
        return array_merge(
            $this->getTeachers(),
            $this->getStudents(function (\User $user): array {
                return $this->mapUser($user, [
                    'studierend' => true,
                    'matrikelnummer' => function (\User $user): ?string {
                        return $user->employeeNumber ?: null;
                    },
                ]);
            })
        );
    }

    private function getTeachers(): array
    {
        $condition = "JOIN `user_inst` AS ui USING (`user_id`)
                      JOIN `Institute` AS i USING (`Institut_id`)
                      WHERE `auth_user_md5`.`perms` = 'dozent'
                        AND `auth_user_md5`.`Vorname` IS NOT NULL
                        AND `auth_user_md5`.`Nachname` IS NOT NULL
                        AND `auth_user_md5`.`Email` IS NOT NULL
                        AND `auth_user_md5`.`locked` = 0
                        AND `auth_user_md5`.`auth_plugin` = 'cas'
                        AND (
                            ui.`Institut_id` IN (:institute_ids)
                            OR i.`fakultaets_id` IN (:institute_ids)
                        )
                      GROUP BY `auth_user_md5`.`user_id`";
        return \User::findAndMapBySQL(
            function (\User $user): array {
                return $this->mapUser($user, ['lehrend' => true]);
            },
            $condition,
            [':institute_ids' => $this->institutes]
        );
    }

    private function mapGender(\User $user): string
    {
        if ($user->geschlecht == 2) {
            return 'weiblich';
        }
        if ($user->geschlecht == 1) {
            return 'maennlich';
        }
        return 'anderes';
    }

    private function mapUser(\User $user, array $replacements = []): array
    {
        $result = [
            'id'                     => $user->id,
            'ordnungsmerkmal'        => $user->idm_id ? "{$user->uid}-{$user->idm_id}": \MosesConnector::NODE_UNDEFINED,
            'matrikelnummer'         => null,
            'benutzername'           => $user->uid ?? '',
            'vorname'                => $user->vorname,
            'nachname'               => $user->nachname,
            'email'                  => $user->email,
            'lehrend'                => false,
            'verwaltend'             => false,
            'studierend'             => false,
            'externerDozent'         => false,
            'organisationseinheitId' => $this->filterInstitutes($user->institute_memberships->pluck('institute')), // TODO
            'geschlecht'             => $this->mapGender($user),
            // Not valid according to xsd?
            // 'titelId'                => Titel::idFrom($user->title_front),
            // 'qualifikationId'        => null,
        ];

        foreach ($replacements as $key => $value) {
            if (is_callable($value)) {
                $value = $value($user);
            }
            $result[$key] = $value;
        }

        return array_filter($result, function ($value) {
            return $value !== null;
        });
    }

    private function filterInstitutes(array $institutes): array
    {
        $institutes = array_filter($institutes, function ($institute) {
            return $institute
                && (
                    in_array($institute->id, $this->institutes)
                    || in_array($institute->fakultaets_id, $this->institutes)
                );
        });
        return array_map(function (\Institute $institute) {
            return $institute->id;
        }, $institutes);
    }
}
