<?php
namespace MosesConnector\RoomDisplay;

use Config;
use Room;

/**
 * Aktiviert öffentliche Belegungspläne (Phase 1).
 */
final class PublicPlanSetup
{
    /**
     * @return array{rooms_updated: int, resources_show_public: bool}
     */
    public static function enable(): array
    {
        Config::get()->RESOURCES_SHOW_PUBLIC_ROOM_PLANS = '1';

        $room_ids = self::resolveRoomIds();
        $updated  = 0;

        foreach ($room_ids as $room_id) {
            $room = Room::find($room_id);
            if (!$room) {
                continue;
            }

            $room->booking_plan_is_public = true;
            if (!$room->requestable) {
                $room->requestable = true;
            }

            if ($room->store()) {
                $updated++;
            }
        }

        return [
            'rooms_updated'          => $updated,
            'resources_show_public'    => (bool) Config::get()->RESOURCES_SHOW_PUBLIC_ROOM_PLANS,
        ];
    }

    /**
     * @return string[]
     */
    private static function resolveRoomIds(): array
    {
        $configured = Config::get()->MOSES_ROOMS;
        if (is_array($configured) && $configured) {
            return $configured;
        }

        if (is_string($configured) && $configured !== '') {
            $decoded = json_decode($configured, true);
            if (is_array($decoded) && $decoded) {
                return $decoded;
            }
        }

        return array_map(
            static fn (Room $room): string => $room->id,
            Room::findAll() ?: []
        );
    }
}
