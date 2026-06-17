<?php
namespace MosesConnector\Types;

class MplFachsemestersemestereintrag extends \MosesConnector\ConfiguredType
{
    public function __invoke(): array
    {
        $semesters = \Semester::findAndMapBySQL(
            function (\Semester $semester) {
                return $semester->id;
            },
            'ende > UNIX_TIMESTAMP()'
        );

        $result = [];

        $this->forEachStudyCoursePartVersion(function (\StgteilVersion $version) use (&$result, $semesters) {
            $fachsemester = 0;
            $version->abschnitte->each(function (\StgteilAbschnitt $abschnitt) use (&$fachsemester) {
                $abschnitt->modulteil_abschnitte->each(function (\ModulteilStgteilabschnitt $item) use (&$fachsemester) {
                    if ($item->fachsemester > $fachsemester) {
                        $fachsemester = $item->fachsemester;
                    }
                });
            });

            for ($i = 1; $i <= $fachsemester; $i += 1) {
                foreach ($semesters as $semester_id) {
                    $result[] = [
                        'id'                => "{$version->id}-fs-{$i}-{$semester_id}",
                        'mplFachsemesterId' => "{$version->id}-fs-{$i}",
                        'semesterId'        => $semester_id,
                    ];
                }
            }
        });

        return $result;
    }
}
