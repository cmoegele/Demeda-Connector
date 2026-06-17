<?php
namespace MosesConnector\Types;

use StudiengangTeil;

class MplStudienordnung extends \MosesConnector\ConfiguredType
{
    public function __invoke(): array
    {
        $result = [];

        $this->forEachStudyCoursePartVersion(function (\StgteilVersion $version) use (&$result) {
            $version_name = 'gültig ab ' . \Semester::find($version->start_sem)->name;
            if ($version->end_sem) {
                $version_name .= ' bis ' . \Semester::find($version->end_sem)->name;
            }
            $result[] = [
                'id'       => $version->id,
                'name'     => $version->getDisplayName(),
                'version'  => $version_name,
                'studiengangId' => $this->get(StudiengangTeil::class)->id,
            ];
        });

        return $result;
    }
}
