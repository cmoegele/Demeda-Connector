<?php
namespace MosesConnector\Types;

class MplFach extends \MosesConnector\ConfiguredType
{
    public function __invoke(): array
    {
        $subject = \Fach::find($this->subject_id);
        return [
            [
                'id'       => $subject->id,
                'name'     => (string) $subject->name,
                'kurzname' => (string) $subject->name_kurz,
            ]
        ];
    }
}
