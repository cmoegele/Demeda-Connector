<?php
namespace MosesConnector\Moses;

use MosesConnector\MosesType;

final class DateAllocation extends MosesType
{
    protected static function getDefinition(): array
    {
        return [
            'id' => 'int',
            'eidFromImport' => 'string',
            'name' => 'string',
            'kurzname' => 'string',
            'mplStudium' => Study::class,
            'mplBasisgruppe' => Basegroup::class,
            'buchungList' => 'array',
        ];
    }

    public int $id;
    public string $eidFromImport;
    public string $name;
    public string $kurzname;
    public Study $mplStudium;
    public Basegroup $mplBasisgruppe;
    public array $buchungList;
}
