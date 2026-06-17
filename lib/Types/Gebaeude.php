<?php
namespace MosesConnector\Types;

class Gebaeude extends \MosesConnector\ConfiguredType
{
    use Traits\GebaeudeTrait;

    public function __invoke(): array
    {
        return array_map(function ($building) {
            return array_merge(
                ['ignoreIfSet' => ['campusId']],
                $building
            );
        }, $this->getBuildings(array_merge($this->rooms, $this->requestable_rooms)));
    }
}
