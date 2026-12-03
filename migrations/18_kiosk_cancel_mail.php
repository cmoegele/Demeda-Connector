<?php

class KioskCancelMail extends Migration
{
    public function description()
    {
        return 'Optionale Kopie der Kiosk-Stornierung an eine feste Adresse';
    }

    public function up()
    {
        if (Config::get()->MOSES_KIOSK_CANCEL_EMAIL !== null) {
            return;
        }

        Config::get()->create('MOSES_KIOSK_CANCEL_EMAIL', [
            'value'       => '',
            'is_default'  => 1,
            'type'        => 'string',
            'range'       => 'global',
            'section'     => 'Moses-Connector',
            'description' => 'Zusätzliche Empfängeradresse (Kopie) für Stornierungen am Türschild',
        ]);
    }

    public function down()
    {
        if (Config::get()->MOSES_KIOSK_CANCEL_EMAIL !== null) {
            Config::get()->delete('MOSES_KIOSK_CANCEL_EMAIL');
        }
    }
}
