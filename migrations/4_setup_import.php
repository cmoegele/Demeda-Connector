<?php
final class SetupImport extends Migration
{
    protected function up()
    {
        Config::get()->create('MOSES_API_URL', [
            'value'       => '',
            'is_default'  => 1,
            'type'        => 'string',
            'range'       => 'global',
            'section'     => 'Moses-Connector',
            'description' => 'URL zur API',
        ]);

        Config::get()->create('MOSES_API_TOKEN', [
            'value'       => '',
            'is_default'  => 1,
            'type'        => 'string',
            'range'       => 'global',
            'section'     => 'Moses-Connector',
            'description' => 'Authentication Token für den Import',
        ]);
    }

    protected function down()
    {
        Config::get()->delete('MOSES_API_TOKEN');
        Config::get()->delete('MOSES_API_URL');
    }
}
