<?php
use MosesConnector\RoomDisplay\PublicPlanSetup;

class RoomDisplay extends Migration
{
    public function description()
    {
        return 'Raumdisplay (Kiosk), temporäre Buchungen und öffentliche Belegungspläne';
    }

    public function up()
    {
        $entries = [
            'MOSES_ROOM_DISPLAY_REFRESH_SECONDS' => [
                'value'       => '60',
                'type'        => 'integer',
                'description' => 'Auto-Refresh des Raumdisplays in Sekunden',
            ],
            'MOSES_ROOM_DISPLAY_RESET_SECONDS' => [
                'value'       => '120',
                'type'        => 'integer',
                'description' => 'Inaktivität bis Rücksprung zur aktuellen Woche (Sekunden)',
            ],
            'MOSES_TEMP_BOOKING_MIN_DAYS' => [
                'value'       => '1',
                'type'        => 'integer',
                'description' => 'Mindestdauer temporärer Buchungen in Tagen',
            ],
            'MOSES_TEMP_BOOKING_MAX_DAYS' => [
                'value'       => '7',
                'type'        => 'integer',
                'description' => 'Höchstdauer temporärer Buchungen in Tagen',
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

        PublicPlanSetup::enable();
    }

    public function down()
    {
        foreach (
            [
                'MOSES_ROOM_DISPLAY_REFRESH_SECONDS',
                'MOSES_ROOM_DISPLAY_RESET_SECONDS',
                'MOSES_TEMP_BOOKING_MIN_DAYS',
                'MOSES_TEMP_BOOKING_MAX_DAYS',
            ] as $field
        ) {
            Config::get()->delete($field);
        }
    }
}
