<?php

class KioskMailFrom extends Migration
{
    public function description()
    {
        return 'Absenderadresse für Buchungs- und Stornierungsmails am Türschild';
    }

    public function up()
    {
        if (Config::get()->MOSES_KIOSK_MAIL_FROM !== null) {
            return;
        }

        Config::get()->create('MOSES_KIOSK_MAIL_FROM', [
            'value'       => '',
            'is_default'  => 1,
            'type'        => 'string',
            'range'       => 'global',
            'section'     => 'Moses-Connector',
            'description' => 'Sichtbare Absenderadresse für Buchungs- und Stornierungsmails. Leer = Absender von Stud.IP.',
        ]);
    }

    public function down()
    {
        if (Config::get()->MOSES_KIOSK_MAIL_FROM !== null) {
            Config::get()->delete('MOSES_KIOSK_MAIL_FROM');
        }
    }
}
