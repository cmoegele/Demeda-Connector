<?php
namespace MosesConnector\Moses;

use MosesConnector\MosesType;

final class SubjectSemesterClassification extends MosesType
{
    protected static function getDefinition(): array
    {
        return [
            'id'              => 'int',
            'eidFromImport'   => 'string',
            'name'            => 'string',
            'kurzname'        => 'string',
            'semester'        => Semester::class,
            'mplBasisgruppe'  => Basegroup::class,
            'mplFachsemester' => SubjectSemester::class,
            'mplStudium'      => Study::class,
        ];
    }

    public int $id;
    public string $eidFromImport;
    public string $name;
    public string $kurzname;
    public Semester $semester;
    public Basegroup $mplBasisgruppe;
    public SubjectSemester $mplFachsemester;
    public Study $mplStudium;
}
