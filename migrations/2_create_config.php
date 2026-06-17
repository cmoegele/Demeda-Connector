<?php
class CreateConfig extends Migration
{
    public function description()
    {
        return 'Creates necessary config items';
    }

    public function up()
    {
        Config::get()->create('MOSES_INSTITUTES', [
            'value'       => json_encode([]),
            'is_default'  => 1,
            'type'        => 'array',
            'range'       => 'global',
            'section'     => 'Moses-Connector',
            'description' => 'Berücksichtigte Fakultäten/Einrichtungen',
        ]);

        Config::get()->create('MOSES_ROOM_USER', [
            'value'       => '',
            'is_default'  => 1,
            'type'        => 'string',
            'range'       => 'global',
            'section'     => 'Moses-Connector',
            'description' => 'Verantwortliche Person für die Räume',
        ]);

        Config::get()->create('MOSES_SUBJECT_ID', [
            'value'       => '',
            'is_default'  => 1,
            'type'        => 'string',
            'range'       => 'global',
            'section'     => 'Moses-Connector',
            'description' => 'Fach, das berücksichigt werden soll',
        ]);
    }

    public function down()
    {
        Config::get()->delete('MOSES_INSTITUTES');
        Config::get()->delete('MOSES_ROOM_USER');
        Config::get()->delete('MOSES_SUBJECT_ID');
    }
}