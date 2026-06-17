<?php
namespace MosesConnector\Types;

use StgteilVersion;

class MplFachsemestermoduleintrag extends \MosesConnector\ConfiguredType
{
    public function __invoke(): array
    {
        $result = [];

        $this->forEachStudyCoursePartVersion(function (StgteilVersion $version) use (&$result) {
            $version->abschnitte->each(function (\StgteilAbschnitt $abschnitt) use (&$result) {
                $abschnitt->modulteil_abschnitte->each(function (\ModulteilStgteilabschnitt $item) use (&$result) {
                    $id = implode('-', [
                        $this->get(StgteilVersion::class)->id,
                        'fs',
                        $item->fachsemester,
                        $item->modulteil->modul_id,
                    ]);
                    $result[$id] = [
                        'id'                => $id,
                        'mplFachsemesterId' => "{$this->get(StgteilVersion::class)->id}-fs-{$item->fachsemester}",
                        'mplModulId'        => $item->modulteil->modul_id,
                        'pflichttyp'        => 'Wahlpflicht', // TODO: Hinreichend?
                    ];
                });
            });
        });

        return array_values($result);
    }
}
