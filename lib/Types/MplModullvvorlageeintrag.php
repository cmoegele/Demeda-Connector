<?php
namespace MosesConnector\Types;

use Course;
use Lvgruppe;
use Modulteil;

class MplModullvvorlageeintrag extends \MosesConnector\ConfiguredType
{
    public function __invoke(): array
    {
        $result = [];

        $this->forEachCourseTopic(function (\CourseTopic $topic) use (&$result) {
            $result[$topic->id] = [
                'id'             => "{$this->get(Lvgruppe::class)->id}-{$this->get(Course::class)->id}-{$topic->id}",
                'mplModulId'     => $this->get(Modulteil::class)->modul_id,
                // 'mplSubmodulId'  => $item->modulteil->id,
                'mplLvVorlageId' => "{$this->get(Course::class)->id}-{$topic->id}",
                'semesterId'     => $this->get(Course::class)->start_semester->id, // TODO: All semesters span?
            ];
        });

        return array_values($result);
    }
}
