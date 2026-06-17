<?php
namespace MosesConnector\Moses;

use MosesConnector\MosesType;

final class SubjectSemester extends MosesType
{
    protected static function getDefinition(): array
    {
        return [
            'id'            => 'int',
            'eidFromImport' => 'string',
            'name'          => 'string',
            'kurzname'      => 'string',
            'nummer'        => 'int',
        ];
    }

    public int $id;
    public string $eidFromImport;
    public string $name;
    public string $kurzname;
    public int $nummer;
}
