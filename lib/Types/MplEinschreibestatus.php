<?php
namespace MosesConnector\Types;

use MosesConnector\Types\Traits\PersonTrait;

class MplEinschreibestatus extends \MosesConnector\ConfiguredType
{
    use PersonTrait;

    public function __invoke(): array
    {
        $result = [];
        $this->getStudents(function (\User $user) use (&$result) : ?array {
            $studycourse = $user->studycourses->findOneBy('fach_id', $this->subject_id);

            if (!$studycourse) {
                return null;
            }

            $semester = \Semester::findCurrent();

            for ($i = $studycourse->semester; $i >= 1; $i--) {
                array_unshift($result, [
                    'id'           => md5("{$semester->id}|{$user->id}"),
                    'mplStudiumId' => $user->id,
                    'semesterId'   => $semester->id,
                    'status'       => $i == 1 ? 'ersteingeschrieben' : 'zurueckgemeldet',
                ]);

                $semester = \Semester::findByTimestamp($semester->beginn - 1);
            }

            return null;
        });

        return $result;
    }
}
