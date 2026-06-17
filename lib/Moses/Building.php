<?php
namespace MosesConnector\Moses;

use MosesConnector\MosesType;

final class Building extends MosesType
{
    protected static function getDefinition(): array
    {
        return [
            'id'        => 'int',
            'eid'       => 'string',
            'name'      => 'string',
            'langname'  => 'string',
            'campusId'  => 'int',
            'campusEid' => 'string',
            'adresse'   => 'string',
            'url'       => 'string',
        ];
    }

    public int $id;
    public ?string $eid = null;
    public string $name;
    public ?string $langname = null;
    public ?int $campusId = null;
    public ?string $campusEid = null;
    public ?string $adresse = null;
    public ?string $url = null;
}
