<?php
return new class extends Migration
{
    protected function up()
    {
        Config::get()->create('MOSES_REQUESTABLE_ROOMS', [
            'value'       => json_encode($this->getRoomsIds()),
            'is_default'  => 1,
            'type'        => 'array',
            'range'       => 'global',
            'section'     => 'Moses-Connector',
            'description' => 'Auswahl der Räume, für die nur Anfragen gestellt werden dürfen',
        ]);
    }

    protected function down()
    {
        Config::get()->delete('MOSES_REQUESTABLE_ROOMS');
    }

    private function getRoomsIds(): array
    {
        return [
            '21a2a487d61cfd7da4c7b54ab1e4ba0d',
            '667ae06aaf936e73c158baeb3bea2e2b',
            '84421cc71100c841cffd07459f4245b2',
            'a6771b957ee406ca63c0f32961034046',
        ];
    }
};
