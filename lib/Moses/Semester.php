<?php
namespace MosesConnector\Moses;

use MosesConnector\MosesType;

final class Semester extends MosesType
{
    protected static function getDefinition(): array
    {
        return [
            'id' => 'int',
            'eidFromImport' => 'string',
            'name' => 'string',
            'kurzname' => 'string',
            'startDate' => 'date',
            'endDate' => 'date',
            'semesterTyp' => ['WINTER', 'SOMMER'],
        ];
    }

    public int $id;
    public string $eidFromImport;
    public string $name;
    public string $kurzname;
    public string $startDate;
    public string $endDate;
    public string $semesterTyp;
}
