<?php
namespace MosesConnector\Types;

class MplLehrformat extends \MosesConnector\ConfiguredType
{
    public function __invoke(): array
    {
        $values = array_filter(
            $GLOBALS['MVV_MODULTEIL']['LERNLEHRFORM']['values'],
            function ($val) {
                return !empty($val['parent']);
            }
        );

        return array_map(
            function ($item, $id) {
                return [
                    'ignore' => ['gruppengroesse'],

                    'id'             => $id,
                    'name'           => $item['name'],
                    'kurzname'       => $item['name'],
                    'gruppengroesse' => null,
                ];
            },
            array_values($values),
            array_keys($values)
        );
    }
}
