<?php
namespace MosesConnector\Moses;

use MosesConnector\MosesType;

final class Study extends MosesType
{
    protected static function getDefinition(): array
    {
        return [
            'id'            => 'int',
            'eidFromImport' => 'string',
            'name'          => 'string',
        ];
    }

    public int $id;
    public string $eidFromImport;
    public string $name;
}
