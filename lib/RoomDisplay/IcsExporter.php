<?php
namespace MosesConnector\RoomDisplay;

use DateTime;
use ResourceBooking;
use Room;

/**
 * iCalendar-Export für Kiosk-QR-Codes.
 */
final class IcsExporter
{
    public static function build(
        Room $room,
        ResourceBooking $booking,
        DateTime $begin,
        DateTime $end,
        string $title
    ): string {
        $building = $room->building ? $room->building->name : '';
        $location = trim($room->name . ($building !== '' ? ', ' . $building : ''));
        $uid      = EventDetailBuilder::eventKey($booking, $begin) . '@mosesconnector.studip';
        $summary  = self::escape($title);
        $desc     = self::escape(trim((string) $booking->description));
        $loc      = self::escape($location);

        $dtstamp = gmdate('Ymd\THis\Z');
        $begin_local = (clone $begin)->setTimezone(new \DateTimeZone('Europe/Berlin'));
        $end_local   = (clone $end)->setTimezone(new \DateTimeZone('Europe/Berlin'));
        $dtstart = $begin_local->format('Ymd\THis');
        $dtend   = $end_local->format('Ymd\THis');

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//MosesConnector//Raumdisplay//DE',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:' . $uid,
            'DTSTAMP:' . $dtstamp,
            'DTSTART;TZID=Europe/Berlin:' . $dtstart,
            'DTEND;TZID=Europe/Berlin:' . $dtend,
            'SUMMARY:' . $summary,
            $desc !== '' ? 'DESCRIPTION:' . $desc : null,
            'LOCATION:' . $loc,
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", array_filter($lines)) . "\r\n";
    }

    private static function escape(string $value): string
    {
        return str_replace(
            ["\\", ';', ',', "\n", "\r"],
            ['\\\\', '\;', '\,', '\n', ''],
            $value
        );
    }
}
