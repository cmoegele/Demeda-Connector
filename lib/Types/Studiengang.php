<?php
namespace MosesConnector\Types;

class Studiengang extends \MosesConnector\ConfiguredType
{
    public function __invoke(): array
    {
        return \StudiengangTeil::findAndMapBySQL(
            function (\StudiengangTeil $teil) {
                if (count($teil->studiengang) > 1) {
                    throw new \Exception('Invalid StudiengangTeil');
                }
                return [
                    'id' => $teil->id,
                    'name' => trim($teil->fach->name . ' ' . $teil->zusatz),
                    'kurzname' => (string) $teil->studiengang->first()->name,
                    'studiengangartId' => (string) $teil->studiengang->first()->abschluss_id,
                    'turnus' => 'WiSe',
                ];
            },
            'fach_id = ?',
            [$this->subject_id]
        );
    }
}
