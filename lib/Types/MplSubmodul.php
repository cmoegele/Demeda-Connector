<?php
namespace MosesConnector\Types;

class MplSubmodul extends \MosesConnector\ConfiguredType
{
    public function __invoke(): array
    {
        $result = [];

        $this->forEachModulePart(function (\Modulteil $modulteil) use (&$result) {
            $result[$modulteil->id] = [
                'id'             => $modulteil->id,
                'name'           => $modulteil->modul->getDisplayName() . ' - ' . $modulteil->getDisplayName(),
                'mplModulId'     => $modulteil->modul_id,
                'mplSubmodultyp' => 'Regulaer',
            ];
        });

        return array_values($result);
    }
}
