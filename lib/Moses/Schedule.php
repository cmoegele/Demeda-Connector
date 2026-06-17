<?php
namespace MosesConnector\Moses;

use MosesConnector\MosesType;

final class Schedule extends MosesType
{
    protected static function getDefinition(): array
    {
        return [
            'id' => 'int',
            'veranstaltungId' => 'int',
            'campusIds' => 'array',
            'dozierendeIds' => 'array',
            'dozierendeEids' => 'array',
            'raumEids' => 'array',
            'end' => 'date',
            'veranstaltung' => 'string',
            'mplGruppeId' => 'int',
            'mplLvVorlageEid' => 'string',
            'raumgruppeIds' => 'array',
            'campus' => 'string',
            'format' => 'string',
            'start' => 'date',
            'campusId' => 'int',
            'mplBasisgruppeIds' => 'array',
            'lvnummer' => 'string',
            'ort' => 'string',
            'formatEid' => 'string',
            'formatId' => 'int',
            'campusEid' => 'string',
            'raumgruppeNames' => 'array',
            'name' => 'string',
            'dozierende' => 'array',
            'veranstaltungEid' => 'string',
            'campusEids' => 'array',
            'raumNames' => 'array',
            'mplLvVorlageId' => 'int',
        ];
    }

    public int $id;
    public int $veranstaltungId;
    public array $campusIds;
    public array $dozierendeIds;
    public array $dozierendeEids;
    public array $raumEids;
    public string $end;
    public string $veranstaltung;
    public int $mplGruppeId;
    public string $mplLvVorlageEid;
    public array $raumgruppeIds;
    public string $campus;
    public string $format;
    public string $start;
    public int $campusId;
    public array $mplBasisgruppeIds;
    public string $lvnummer;
    public string $ort;
    public string $formatEid;
    public int $formatId;
    public string $campusEid;
    public array $raumgruppeNames;
    public string $name;
    public array $dozierende;
    public string $veranstaltungEid;
    public array $campusEids;
    public array $raumNames;
    public int $mplLvVorlageId;
}
