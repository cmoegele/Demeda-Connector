<?php

class TempBookingHours extends Migration
{
    public function description()
    {
        return 'Temporäre Buchungen: 1–8 Stunden am selben Tag (statt mehrtägig)';
    }

    public function up()
    {
        $entries = [
            'MOSES_TEMP_BOOKING_MIN_HOURS' => [
                'value'       => '1',
                'type'        => 'integer',
                'description' => 'Mindestdauer temporärer Buchungen in Stunden',
            ],
            'MOSES_TEMP_BOOKING_MAX_HOURS' => [
                'value'       => '8',
                'type'        => 'integer',
                'description' => 'Höchstdauer temporärer Buchungen in Stunden',
            ],
        ];

        foreach ($entries as $field => $meta) {
            if (Config::get()->$field !== null) {
                continue;
            }

            Config::get()->create($field, [
                'value'       => $meta['value'],
                'is_default'  => 1,
                'type'        => $meta['type'],
                'range'       => 'global',
                'section'     => 'Moses-Connector',
                'description' => $meta['description'],
            ]);
        }
    }

    public function down()
    {
        foreach (['MOSES_TEMP_BOOKING_MIN_HOURS', 'MOSES_TEMP_BOOKING_MAX_HOURS'] as $field) {
            if (Config::get()->$field !== null) {
                Config::get()->delete($field);
            }
        }
    }
}
