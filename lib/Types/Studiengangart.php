<?php
namespace MosesConnector\Types;

class Studiengangart extends \MosesConnector\ConfiguredType
{
    public function __invoke(): array
    {
        return \StudiengangTeil::findAndMapBySQL(
            function (\StudiengangTeil $teil) {
                if (count($teil->studiengang) > 1) {
                    throw new \Exception('Invalid StudiengangTeil');
                }

                /* @var \Abschluss $degree */
                $degree = $teil->studiengang->first()->abschluss;
                return [
                    'id'       => $degree->id,
                    'name'     => (string) $degree->name,
                    'kurzname' => (string) $degree->name_kurz ?: (string) $degree->name,
                ];
            },
            'fach_id = ?',
            [$this->subject_id]
        );
    }
}
