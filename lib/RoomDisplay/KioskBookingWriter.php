<?php
namespace MosesConnector\RoomDisplay;

use DateTime;
use DBManager;
use InvalidArgumentException;
use Room;

/**
 * Legt Kiosk-Reservierungen direkt in resource_bookings an (ohne Stud.IP-Benutzer).
 */
final class KioskBookingWriter
{
    /**
     * @return string booking id
     */
    public static function insert(
        Room $room,
        DateTime $begin,
        DateTime $end,
        string $description,
        string $internalComment
    ): string {
        $description = trim($description);
        if ($description === '') {
            throw new InvalidArgumentException(_('Beschreibung fehlt.'));
        }

        $now        = time();
        $booking_id = self::stableId('booking-' . $room->id . '-' . $begin->format('c') . '-' . $end->format('c'));
        $range_id   = self::stableId('kiosk-range-' . $booking_id);
        $interval_id = self::stableId('interval-' . $booking_id);

        $db = DBManager::get();

        $db->execute(
            'INSERT INTO resource_bookings
                (id, resource_id, range_id, description, begin, end, repeat_end, mkdate, chdate,
                 internal_comment, preparation_time, booking_type, booking_user_id,
                 repetition_interval, weekdays, subsequent_time)
             VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, \'\', \'\', \'\', 0)',
            [
                $booking_id,
                $room->id,
                $range_id,
                $description,
                $begin->getTimestamp(),
                $end->getTimestamp(),
                $end->getTimestamp(),
                $now,
                $now,
                $internalComment,
                \ResourceBooking::TYPE_RESERVATION,
            ]
        );

        $db->execute(
            'INSERT INTO resource_booking_intervals
                (interval_id, resource_id, booking_id, begin, end, mkdate, chdate, takes_place)
             VALUES
                (?, ?, ?, ?, ?, ?, ?, 1)',
            [
                $interval_id,
                $room->id,
                $booking_id,
                $begin->getTimestamp(),
                $end->getTimestamp(),
                $now,
                $now,
            ]
        );

        return $booking_id;
    }

    public static function remove(string $bookingId, string $roomId): void
    {
        $db = DBManager::get();
        $db->execute(
            'DELETE FROM resource_booking_intervals WHERE booking_id = ? AND resource_id = ?',
            [$bookingId, $roomId]
        );
        $db->execute(
            'DELETE FROM resource_bookings WHERE id = ? AND resource_id = ?',
            [$bookingId, $roomId]
        );
    }

    private static function stableId(string $seed): string
    {
        return substr(md5('moses-kiosk-' . $seed), 0, 32);
    }
}
