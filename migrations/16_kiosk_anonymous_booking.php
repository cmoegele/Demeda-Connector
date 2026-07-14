<?php

class KioskAnonymousBooking extends Migration
{
    public function description()
    {
        return 'Anonyme Temporärbuchungen am Kiosk ohne Stud.IP-Login';
    }

    public function up()
    {
        if (Config::get()->MOSES_KIOSK_BOOKING_ENABLED !== null) {
            return;
        }

        Config::get()->create('MOSES_KIOSK_BOOKING_ENABLED', [
            'value'       => '1',
            'is_default'  => 1,
            'type'        => 'boolean',
            'range'       => 'global',
            'section'     => 'Moses-Connector',
            'description' => 'Temporäre Raumbuchung am Kiosk ohne Anmeldung erlauben',
        ]);
    }

    public function down()
    {
        if (Config::get()->MOSES_KIOSK_BOOKING_ENABLED !== null) {
            Config::get()->delete('MOSES_KIOSK_BOOKING_ENABLED');
        }
    }
}
