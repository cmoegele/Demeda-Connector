<?php
namespace MosesConnector\Types;

use Course;
use CourseTopic;
use Modulteil;

class MplLvVorlage extends \MosesConnector\ConfiguredType
{
    public function __invoke(): array
    {
        $semester_id = \Request::option('semester');

        $result = [];

        $this->forEachCourseTopic(function (CourseTopic $topic) use (&$result, $semester_id) {
            if ($semester_id && $this->get(Course::class)->start_semester->id !== $semester_id) {
                return;
            }

            $result[$topic->id] = [
                'ignoreIfSet' => ['dauer'],

                'id'                => "{$this->get(Course::class)->id}-{$topic->id}",
                'name'              => $this->get(Course::class)->getFullName('number-name') . ' - ' . $topic->title,
                'mplLehrformatId'   => $this->get(Modulteil::class)->lernlehrform,
                'mplFachId'         => $this->subject_id,
                'dauer'             => 1,
                'interdisziplinaer' => false,
            ];
        });

        return array_values($result);
    }
}
