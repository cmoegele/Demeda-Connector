<?php
namespace MosesConnector\RoomDisplay;

use Config;

/**
 * Steuert anonyme Temporärbuchungen am Kiosk (ohne Stud.IP-Login).
 */
final class KioskBookingPolicy
{
    public static function isEnabled(): bool
    {
        $value = Config::get()->MOSES_KIOSK_BOOKING_ENABLED;

        if ($value === null) {
            return true;
        }

        if (is_bool($value)) {
            return $value;
        }

        return !in_array((string) $value, ['0', 'false', 'no', 'off'], true);
    }
}
