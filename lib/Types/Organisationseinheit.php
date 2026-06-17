<?php
namespace MosesConnector\Types;

class Organisationseinheit extends \MosesConnector\ConfiguredType
{
    public function __invoke(): array
    {
        $condition = "Institut_id IN (:institute_ids) OR fakultaets_id IN (:institute_ids)";
        return \Institute::findAndMapBySQL(
            function (\Institute $institute) {
                $result = [
                    'ignore'   => 'campusId',
                    'id'       => $institute->id,
                    'name'     => (string) $institute->name,
                    'kurzname' => (string) $institute->name,
                    'typId'    => $institute->type,
                ];
                if ($institute->fakultaets_id !== $institute->id) {
                    $result['elterId'] = $institute->fakultaets_id;
                };
                return $result;
            },
            $condition,
            [':institute_ids' => $this->institutes]
        );
    }
}
