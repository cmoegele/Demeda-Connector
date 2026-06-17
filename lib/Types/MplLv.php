<?php
namespace MosesConnector\Types;

use Course;
use Modulteil;

final class MplLv extends \MosesConnector\ConfiguredType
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
                'ignore'      => [
                    'simulationspatient',
                    'raumkriterium',
                    'bearbeitbarerKommentar',
                    'nichtBearbeitbarerKommentar',
                    'zeitwunsch',
                    'raumpraeferenzId',
                    'interdisziplinaer',
                ],
                'ignoreIfSet' => ['dauer'],

                'id'                 => "{$this->get(Course::class)->id}-{$topic->id}",
                'name'               => $this->get(Course::class)->getFullName('number-name') . ' - ' . $topic->title,
                'semesterId'         => $this->get(Course::class)->start_semester->id,
                'mplLehrformatId'    => $this->get(Modulteil::class)->lernlehrform,
                'mplFachId'          => $this->subject_id,
                'dauer'              => 1,
                'interdisziplinaer'  => false,
                'lvNummer'           => $this->get(Course::class)->veranstaltungsnummer ?: '',
                'lvBeschreibung'     => $this->get(Course::class)->getFullName('number-name') . ' - ' . $topic->title,
                'simulationspatient' => false,
            ];

            $previous_id = $this->getPredecessorTopicId($topic->id);
            if ($previous_id) {
                $result[$topic->id]['vorgaengerId'] = $previous_id;
            }
        });

        return array_values($result);
    }

    private function getPredecessorTopicId(string $topic_id): ?string
    {
        $query = "SELECT CONCAT(`seminar_id`, '-', `previous_id`)
                  FROM `moses_topic_history`
                  JOIN `themen` ON `issue_id` = `previous_id`
                  WHERE `topic_id` = ?";
        return \DBManager::get()->fetchColumn($query, [$topic_id]);
    }
}
