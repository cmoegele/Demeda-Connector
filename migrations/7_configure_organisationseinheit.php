<?php
final class ConfigureOrganisationseinheit extends Migration
{
    protected function up()
    {
        Config::get()->create('MOSES_ORGANISATIONSEINHEITEN', [
            'value'       => json_encode($this->getOrganisationseinheiten()),
            'is_default'  => 1,
            'type'        => 'array',
            'range'       => 'global',
            'section'     => 'Moses-Connector',
            'description' => 'Organisationseinheiten für die Räume',
        ]);
    }

    protected function down()
    {
        Config::get()->delete('MOSES_ORGANISATIONSEINHEITEN');
    }

    private function getOrganisationseinheiten(): array
    {
        return [
            '91f72fca4f527750ecef2e176fec6d53',
            'd7104c8ee063408e967c81d97becc00f',
        ];
    }
}
