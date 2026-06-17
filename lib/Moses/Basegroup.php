<?php
namespace MosesConnector\Moses;

use MosesConnector\MosesType;

final class Basegroup extends MosesType
{
    protected static function getDefinition(): array
    {
        return [
            'id'           => 'int',
            'name'         => 'string',
            'kurzname'     => 'string',
            'mittelname'   => 'string',
            'fachsemester' => 'int',
            'studiengang'  => 'string,',
        ];
    }

    public int $id;
    public string $name;
    public string $kurzname;
    public string $mittelname;
    public int $fachsemester;
    public string $studiengang;

}
