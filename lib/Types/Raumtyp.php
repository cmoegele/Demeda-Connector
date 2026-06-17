<?php
namespace MosesConnector\Types;

class Raumtyp extends \MosesConnector\ConfiguredType
{
    use Traits\RaumtypTrait;

    public function __invoke(): array
    {
        return $this->getRoomTypeInfo(array_merge($this->rooms, $this->requestable_rooms));
    }
}
