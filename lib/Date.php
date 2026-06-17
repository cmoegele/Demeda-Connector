<?php
namespace MosesConnector;

class Date extends \DateTime
{
    public static function createFromFormat($format, $time, \DateTimeZone $timezone = null)
    {
        $date = parent::createFromFormat($format, $time, $timezone);
        if ($date === false) {
            return false;
        }

        $self = new self();
        $self->setTimestamp($date->getTimestamp());
        return $self;
    }
}
