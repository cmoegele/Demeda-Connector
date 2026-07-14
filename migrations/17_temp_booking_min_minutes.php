<?php

class TempBookingMinMinutes extends Migration
{
    public function description()
    {
        return 'Temporäre Buchungen: Mindestdauer 15 Minuten (statt 1 Stunde)';
    }

    public function up()
    {
        if (Config::get()->MOSES_TEMP_BOOKING_MIN_MINUTES !== null) {
            return;
        }

        Config::get()->create('MOSES_TEMP_BOOKING_MIN_MINUTES', [
            'value'       => '15',
            'is_default'  => 1,
            'type'        => 'integer',
            'range'       => 'global',
            'section'     => 'Moses-Connector',
            'description' => 'Mindestdauer temporärer Buchungen in Minuten',
        ]);
    }

    public function down()
    {
        if (Config::get()->MOSES_TEMP_BOOKING_MIN_MINUTES !== null) {
            Config::get()->delete('MOSES_TEMP_BOOKING_MIN_MINUTES');
        }
    }
}
