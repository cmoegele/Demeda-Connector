<?php
namespace MosesConnector\Types;

class Campus extends \MosesConnector\Type
{
    public function __invoke(): array
    {
        return [
            [
                'id'       => 'uol',
                'name'     => 'Haarentor',
                'kurzname' => 'Haarentor',
            ]
        ];
    }
}
