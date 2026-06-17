<?php
namespace MosesConnector\Types;

class Ferien extends \MosesConnector\Type
{
    public function __invoke(): array
    {
        return \SemesterHoliday::findAndMapBySQL(
            function (\SemesterHoliday $holiday) {
                return [
                    'id'             => $holiday->id,
                    'name'           => (string) $holiday->name,
                    'startzeitpunkt' => \DateTime::createFromFormat('U', $holiday->beginn),
                    'endzeitpunkt'   => \DateTime::createFromFormat('U', $holiday->ende),
                ];
            },
            '1'
        );
    }
}
