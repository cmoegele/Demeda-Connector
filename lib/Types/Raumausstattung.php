<?php
namespace MosesConnector\Types;

class Raumausstattung extends \MosesConnector\ConfiguredType
{
    use Traits\RaumausstattungTrait;

    public function __invoke(): array
    {
        return $this->getEquipments(array_merge($this->rooms, $this->requestable_rooms));
    }
}
