<?php
namespace MosesConnector\Moses;

use MosesConnector\MosesType;

final class Room extends MosesType
{
    protected static function getDefinition(): array
    {
        return [
            'id'                     => 'int',
            'eid'                    => 'string',
            'name'                   => 'string',
            'langname'               => 'string',
            'raumtypId'              => 'int',
            'raumtypEid'             => 'string',
            'gebaeudeId'             => 'int',
            'gebaeudeEid'            => 'string',
            'anzahlPlaetze'          => 'int',
            'klausurplaetzeWeit'     => 'int',
            'klausurplaetzeEng'      => 'int',
            'zentralverwaltet'       => 'bool',
            'organisationseinheitId' => 'array',
            'ausstattungId'          => 'array',
            'url'                    => 'string',
            'groesse'                => 'float',
            'stockwerk'              => 'string',
            'hinweise'               => 'string',
        ];
    }

    public int $id;
    public ?string $eid = null;
    public string $name;
    public ?string $langname = null;
    public ?int $raumtypId = null;
    public ?string $raumtypEid = null;
    public ?int $gebaeudeId = null;
    public ?string $gebaeudeEid = null;
    public ?int $anzahlPlaetze = null;
    public ?int $klausurplaetzeWeit = null;
    public ?int $klausurplaetzeEng = null;
    public ?bool $zentralverwaltet = null;
    public array $organisationseinheitId = [];
    public array $ausstattungId = [];
    public ?string $url = null;
    public ?float $groesse = null;
    public ?string $stockwerk = null;
    public ?string $hinweise = null;
}
