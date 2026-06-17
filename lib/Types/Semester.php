<?php
namespace MosesConnector\Types;

class Semester extends \MosesConnector\Type
{
    public function __invoke(): array
    {
        return \Semester::findAndMapBySQL(
            function (\Semester $semester) {
                return [
                    'ignoreIfSet' => ['anfangsdatumVorlesung', 'enddatumVorlesung', 'anfangsdatum', 'enddatum'],

                    'id'                    => (string) $semester->id,
                    'name'                  => (string) $semester->name,
                    'semestertyp'           => date('n', $semester->beginn) > 6 ? 'WiSe' : 'SoSe',
                    'anfangsdatum'          => \MosesConnector\Date::createFromFormat('U', $semester->beginn),
                    'enddatum'              => \MosesConnector\Date::createFromFormat('U', $semester->ende),
                    'anfangsdatumVorlesung' => \MosesConnector\Date::createFromFormat('U', $semester->vorles_beginn),
                    'enddatumVorlesung'     => \MosesConnector\Date::createFromFormat('U', $semester->vorles_ende),
                ];
            },
            '1'
        );
    }
}
