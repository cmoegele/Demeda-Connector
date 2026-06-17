<?php
final class ConfigureRooms extends Migration
{
    protected function up()
    {
        Config::get()->delete('MOSES_ROOM_USER');

        Config::get()->create('MOSES_ROOMS', [
            'value'       => json_encode($this->getRoomsIds()),
            'is_default'  => 1,
            'type'        => 'array',
            'range'       => 'global',
            'section'     => 'Moses-Connector',
            'description' => 'Auswahl der Räume',
        ]);
    }

    protected function down()
    {
        Config::get()->delete('MOSES_ROOMS');

        Config::get()->create('MOSES_ROOM_USER', [
            'value'       => '',
            'is_default'  => 1,
            'type'        => 'string',
            'range'       => 'global',
            'section'     => 'Moses-Connector',
            'description' => 'Verantwortliche Person für die Räume',
        ]);
    }

    private function getRoomsIds(): array
    {
        return [
            '05d8e3e47dc62bd80d8fbaccf64f7ad9',
            '0698dc1930b4a7e0e9206dfadf86b03b',
            '1244884fa2f3fd468f42093c1ddb6811',
            '1a74922bf234932494fd7ca77272dee2',
            '21d6e1181c3afceb33e53e9cd45be47e',
            '3508b0ca4358553b984397ba6466afce',
            '47232a0b0eab6d658fcf8631eb58da51',
            '4a3f9065636ae50c836e7b527ff385f7',
            '647c5524c856f46b593e6b1f368877c0',
            '65b03a75f76082da59008281f27ef07c',
            '6607e826af09c79cb2774f9ebaa6fb2a',
            '8a07642683500d07a0d96a061b2d101b',
            '8d4ca4675824413bfa31db7e8c6bfb33',
            '969322fa1b7af330eb73b3690ef79d0e',
            '9adfa78faecf11f7f36319bcf511a4c8',
            '9b08afd0cea6d451bc8d412be361ac4b',
            '9c194471a39753c9098fdb139a1eebee',
            'aaa8104ddefd36ef3bc04da76254c1f2',
            'aed8fa232eec72e1abcee210999fbf6b',
            'b2fcb95f113936a3be369af3f2a65768',
            'b382fcd7e8e5af6165c2750ae9a7194f',
            'bcfeba3b2b3a01b0f0ed7349ada1ca6b',
            'c6cd369dddfa0bde4e18a47f293b015e',
            'c75ff1acd1c9045925818847f6d323b7',
            'ca7b8e158a54538453824bf2cf84dc33',
            'ce614a4a0c5c67f7dc6f0de97d222930',
            'cf247abaf903860c74745c03328e5c28',
            'de1232cca037e97b5a396eb27c826c0a',
            'e16f05e7ae1dbe38e1fe962a9febbb95',
            'efc47ad9e41a324fdbc3dfce36c181fe',
            'f8734e1ea31bfc8d2ced6f144a1d7800',
            'fe40aa79d959f39894dc101c93980ab6',
        ];
    }
}
