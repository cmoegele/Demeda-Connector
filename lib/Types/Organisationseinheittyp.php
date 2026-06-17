<?php
namespace MosesConnector\Types;

class Organisationseinheittyp extends \MosesConnector\Type
{
    public function __invoke(): array
    {
        return array_map(function ($id, $data) {
            return [
                'id'   => $id,
                'name' => $data['name'],
            ];
        }, array_keys($GLOBALS['INST_TYPE']), array_values($GLOBALS['INST_TYPE']));
    }
}
