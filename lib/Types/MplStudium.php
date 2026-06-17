<?php
namespace MosesConnector\Types;

use MosesConnector\Types\Traits\PersonTrait;

class MplStudium extends \MosesConnector\ConfiguredType
{
    use PersonTrait;

    public function __invoke(): array
    {
        $studiengang = new Studiengang();
        $studiengang_id = $studiengang()[0]['id'];

        return $this->getStudents(function (\User $user) use ($studiengang_id) : array {
            $studycourse = $user->studycourses->findOneBy('fach_id', $this->subject_id);

            return [
                'id'               => $user->id,
                'personId'         => $user->id,
                'studiengangId'    => $studiengang_id,
                'fachstatus'       => 'Hauptfach',
                'fachsemester'     => $studycourse ? (int)$studycourse->semester : null,
            ];
        });
    }
}
