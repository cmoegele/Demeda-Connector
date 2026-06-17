<?php
namespace MosesConnector\Types;

class Raum extends \MosesConnector\ConfiguredType
{
    use Traits\RaumTrait;

    public function __invoke(): array
    {
        return $this->getRooms(array_merge($this->rooms, $this->requestable_rooms));
    }
}
