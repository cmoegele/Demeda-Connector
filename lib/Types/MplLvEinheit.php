<?php
namespace MosesConnector\Types;

use Course;

class MplLvEinheit extends \MosesConnector\ConfiguredType
{
    public function __invoke(): array
    {
        $semester_id = \Request::option('semester');

        $result = [];

        $this->forEachCourseTopic(function (\CourseTopic $topic) use (&$result, $semester_id) {
            if ($semester_id && $this->get(Course::class)->start_semester->id !== $semester_id) {
                return;
            }

            $result[$topic->id] = [
                'id'             => "lv-{$this->get(Course::class)->id}-{$topic->id}",
                'mplLvVorlageId' => "{$this->get(Course::class)->id}-{$topic->id}",
                'nummer'         => $this->get(Course::class)->veranstaltungsnummer ?: '',
                'beschreibung'   => $this->get(Course::class)->getFullName('number-name') . ' - ' . $topic->title,
                'index'          => 1,
            ];
        });

        return array_values($result);
    }
}
