<?php
class ConfigureLocation extends Migration
{
    public function description()
    {
        return 'Adds config for default Stud.IP location when importing Moses buildings';
    }

    public function up()
    {
        Config::get()->create('MOSES_LOCATION_ID', [
            'value'       => '',
            'is_default'  => 1,
            'type'        => 'string',
            'range'       => 'global',
            'section'     => 'Moses-Connector',
            'description' => 'Standort für neu importierte Gebäude',
        ]);
    }

    public function down()
    {
        Config::get()->delete('MOSES_LOCATION_ID');
    }
}
