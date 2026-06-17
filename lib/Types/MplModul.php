<?php
namespace MosesConnector\Types;

class MplModul extends \MosesConnector\ConfiguredType
{
    public function __invoke(): array
    {
        $result = [];

        $this->forEachModule(function (\Modul $modul) use (&$result) {
            $result[$modul->id] = [
                'id'         => $modul->id,
                'name'       => $modul->getDisplayName(),
                'kurzname'   => $modul->code,
            ];
        });

        return array_values($result);
    }
}
