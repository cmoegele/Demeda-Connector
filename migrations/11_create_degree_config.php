<?php
class CreateDegreeConfig extends Migration
{
    public function description()
    {
        return 'Creates necessary degree config item';
    }

    public function up()
    {
        Config::get()->create('MOSES_DEGREE_ID', [
            'value'       => '',
            'is_default'  => 1,
            'type'        => 'string',
            'range'       => 'global',
            'section'     => 'Moses-Connector',
            'description' => 'Abschluss, der berücksichigt werden soll',
        ]);
    }

    public function down()
    {
        Config::get()->delete('MOSES_DEGREE_ID');
    }
}
