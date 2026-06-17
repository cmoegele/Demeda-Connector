<?php
namespace MosesConnector\Types;

class MplFachsemester extends \MosesConnector\ConfiguredType
{
    public function __invoke(): array
    {
        $result = [];

        $this->forEachStudyCoursePartVersion(function (\StgteilVersion $version) use (&$result) {
            $fachsemester = 0;
            $version->abschnitte->each(function (\StgteilAbschnitt $abschnitt) use (&$fachsemester) {
                $abschnitt->modulteil_abschnitte->each(function (\ModulteilStgteilabschnitt $item) use (&$fachsemester) {
                    if ($item->fachsemester > $fachsemester) {
                        $fachsemester = $item->fachsemester;
                    }
                });
            });

            for ($i = 1; $i <= $fachsemester; $i += 1) {
                $result[] = [
                    'id'                  => "{$version->id}-fs-{$i}",
                    'mplStudienordnungId' => $version->id,
                    'nummer'              => $i,
                ];
            }
        });

        return $result;
    }
}
