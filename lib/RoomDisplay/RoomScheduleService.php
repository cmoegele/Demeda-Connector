<?php
namespace MosesConnector\RoomDisplay;

use Config;
use DateTime;
use ResourceBooking;
use Room;
use User;

/**
 * Liefert Belegungsdaten für das Raumdisplay (Kiosk, Raumaushang-Stil).
 */
final class RoomScheduleService
{
    private const GRID_HOUR_START = 8;
    private const GRID_HOUR_END = 21;
    private const GRID_SLOT_MINUTES = 30;
    /** @var int[] Mo–Fr */
    private const DISPLAY_WEEKDAYS = [1, 2, 3, 4, 5];

    private Room $room;

    public function __construct(Room $room)
    {
        $this->room = $room;
    }

    public static function findPublicRoom(string $room_id): ?Room
    {
        $resource = \Resource::find($room_id);
        if (!$resource) {
            return null;
        }

        $room = $resource->getDerivedClassInstance();
        if (!$room instanceof Room) {
            return null;
        }

        if (!$room->booking_plan_is_public) {
            return null;
        }

        return $room;
    }

    /**
     * @return array<string, mixed>
     */
    public function buildWeekPayload(DateTime $week_anchor): array
    {
        $week_start = self::mondayOfWeek($week_anchor);
        $week_end   = (clone $week_start)->modify('+4 days')->setTime(23, 59, 59);

        $bookings = ResourceBooking::findByResourceAndTimeRanges(
            $this->room,
            [
                [
                    'begin' => $week_start->getTimestamp(),
                    'end'   => $week_end->getTimestamp(),
                ],
            ],
            [
                ResourceBooking::TYPE_NORMAL,
                ResourceBooking::TYPE_RESERVATION,
                ResourceBooking::TYPE_LOCK,
            ]
        );

        $slots = [];
        foreach ($bookings as $booking) {
            foreach ($booking->getEventDataForTimeRange($week_start, $week_end) as $event) {
                $slots[] = $this->eventToSlot($event, $booking);
            }
        }

        usort($slots, static fn (array $a, array $b): int => strcmp($a['begin'], $b['begin']));

        $now = new DateTime();
        $ics_base = $this->icsBaseUrl();
        $grid = $this->buildGrid($slots, $week_start, $now, $ics_base);

        return [
            'room' => [
                'id'       => $this->room->id,
                'name'     => $this->room->name,
                'building' => $this->room->building ? $this->room->building->name : '',
                'seats'    => (int) ($this->room->seats ?? 0),
            ],
            'week_start'    => $week_start->format('Y-m-d'),
            'week_end'      => $week_end->format('Y-m-d'),
            'calendar_week' => (int) $week_start->format('W'),
            'calendar_year' => (int) $week_start->format('o'),
            'now'           => $this->findCurrentSlot($slots, $now),
            'next'          => $this->findNextSlot($slots, $now),
            'grid'          => $grid,
            'hint'          => trim((string) (Config::get()->MOSES_ROOM_DISPLAY_HINT ?? '')),
        ];
    }

    /**
     * @param object $event Studip\Calendar\EventData
     */
    private function eventToSlot(object $event, ResourceBooking $booking): array
    {
        $title = trim((string) ($event->title ?? ''));
        if ($title === '') {
            $title = $this->fallbackTitle($booking);
        }

        $begin = $event->begin instanceof DateTime ? $event->begin : new DateTime($event->begin);
        $end   = $event->end instanceof DateTime ? $event->end : new DateTime($event->end);

        return [
            'title'    => $title,
            'subtitle' => $this->eventSubtitle($booking),
            'begin'    => $begin->format(DateTime::ATOM),
            'end'      => $end->format(DateTime::ATOM),
            'type'     => $this->bookingTypeLabel((int) $booking->booking_type),
            'module'   => self::moduleCssClass($title),
            'detail'   => EventDetailBuilder::build($this->room, $booking, $begin, $end, $title),
        ];
    }

    private function icsBaseUrl(): string
    {
        $plugin = \PluginManager::getInstance()->getPlugin('MosesConnector');
        if (!$plugin) {
            return '';
        }

        return \PluginEngine::getURL(
            $plugin,
            [],
            'room_display/ics/' . $this->room->id
        );
    }

    private function eventSubtitle(ResourceBooking $booking): string
    {
        $name = trim((string) $booking->getAssignedUserName());
        if ($name !== '') {
            return preg_replace('/\s+/', ' ', $name) ?? $name;
        }

        if ($booking->booking_user instanceof User) {
            return $booking->booking_user->getFullName();
        }

        return '';
    }

    private function fallbackTitle(ResourceBooking $booking): string
    {
        if (trim((string) $booking->description) !== '') {
            return trim((string) $booking->description);
        }

        return match ((int) $booking->booking_type) {
            ResourceBooking::TYPE_LOCK        => _('Gesperrt'),
            ResourceBooking::TYPE_RESERVATION => _('Reserviert'),
            default                           => _('Belegt'),
        };
    }

    private function bookingTypeLabel(int $type): string
    {
        return match ($type) {
            ResourceBooking::TYPE_LOCK        => 'lock',
            ResourceBooking::TYPE_RESERVATION => 'reservation',
            default                           => 'booking',
        };
    }

    /**
     * @param array<int, array<string, mixed>> $slots
     * @return array<string, mixed>
     */
    private function buildGrid(array $slots, DateTime $week_start, DateTime $now, string $ics_base): array
    {
        $hour_start = self::GRID_HOUR_START;
        $hour_end   = self::GRID_HOUR_END;
        $slot_min   = self::GRID_SLOT_MINUTES;
        $grid_start = $hour_start * 60;
        $grid_end   = $hour_end * 60;
        $slot_count = (int) (($grid_end - $grid_start) / $slot_min);

        $columns = [];
        $date_by_column = [];
        foreach (self::DISPLAY_WEEKDAYS as $index => $weekday) {
            $day = clone $week_start;
            if ($weekday > 1) {
                $day->modify('+' . ($weekday - 1) . ' days');
            }
            $columns[] = [
                'index'    => $index,
                'date'     => $day->format('Y-m-d'),
                'label'    => self::weekdayLabel($weekday),
                'sublabel' => $day->format('d.m.'),
            ];
            $date_by_column[$day->format('Y-m-d')] = $index;
        }

        $events = [];
        $now_ts = $now->getTimestamp();

        foreach ($slots as $slot) {
            $begin = new DateTime($slot['begin']);
            $end   = new DateTime($slot['end']);
            $date  = $begin->format('Y-m-d');

            if (!isset($date_by_column[$date])) {
                continue;
            }

            $begin_minutes = (int) $begin->format('G') * 60 + (int) $begin->format('i');
            $end_minutes   = (int) $end->format('G') * 60 + (int) $end->format('i');

            if ($end_minutes <= $grid_start || $begin_minutes >= $grid_end) {
                continue;
            }

            $clipped_begin = max($begin_minutes, $grid_start);
            $clipped_end   = min($end_minutes, $grid_end);

            $top  = (int) floor(($clipped_begin - $grid_start) / $slot_min);
            $span = max(1, (int) ceil(($clipped_end - $clipped_begin) / $slot_min));

            $slot_begin_ts = $begin->getTimestamp();
            $slot_end_ts   = $end->getTimestamp();

            $events[] = [
                'column'   => $date_by_column[$date],
                'top'      => $top,
                'span'     => $span,
                'title'    => $slot['title'],
                'subtitle' => $slot['subtitle'],
                'time'     => $begin->format('H:i') . '–' . $end->format('H:i'),
                'type'     => $slot['type'],
                'module'   => $slot['module'] ?? self::moduleCssClass((string) $slot['title']),
                'current'  => $slot_begin_ts <= $now_ts && $now_ts < $slot_end_ts,
                'detail'   => $slot['detail'],
                'ics_url'  => $ics_base !== '' && isset($slot['detail']['key'])
                    ? $ics_base . '/' . rawurlencode((string) $slot['detail']['key'])
                    : '',
            ];
        }

        $hours = [];
        for ($hour = $hour_start; $hour < $hour_end; $hour++) {
            $hours[] = sprintf('%d:00', $hour);
        }

        return [
            'hour_start'   => $hour_start,
            'hour_end'     => $hour_end,
            'slot_minutes' => $slot_min,
            'slot_count'   => $slot_count,
            'hours'        => $hours,
            'columns'      => $columns,
            'events'       => $events,
        ];
    }

    private static function weekdayLabel(int $weekday): string
    {
        return match ($weekday) {
            1 => _('Montag'),
            2 => _('Dienstag'),
            3 => _('Mittwoch'),
            4 => _('Donnerstag'),
            5 => _('Freitag'),
            6 => _('Samstag'),
            7 => _('Sonntag'),
            default => '',
        };
    }

    /**
     * @param array<int, array<string, mixed>> $slots
     */
    private function findCurrentSlot(array $slots, DateTime $now): ?array
    {
        $ts = $now->getTimestamp();
        foreach ($slots as $slot) {
            $begin = (new DateTime($slot['begin']))->getTimestamp();
            $end   = (new DateTime($slot['end']))->getTimestamp();
            if ($begin <= $ts && $ts < $end) {
                return $this->publicSlot($slot);
            }
        }

        return null;
    }

    /**
     * @param array<int, array<string, mixed>> $slots
     */
    private function findNextSlot(array $slots, DateTime $now): ?array
    {
        $ts = $now->getTimestamp();
        foreach ($slots as $slot) {
            $begin = (new DateTime($slot['begin']))->getTimestamp();
            if ($begin > $ts) {
                return $this->publicSlot($slot);
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $slot
     * @return array<string, mixed>
     */
    private function publicSlot(array $slot): array
    {
        return [
            'title' => $slot['title'],
            'begin' => (new DateTime($slot['begin']))->format('d.m.Y H:i'),
            'end'   => (new DateTime($slot['end']))->format('H:i'),
            'type'  => $slot['type'],
        ];
    }

    public static function mondayOfWeek(DateTime $date): DateTime
    {
        $monday = clone $date;
        $monday->setTime(0, 0, 0);
        $weekday = (int) $monday->format('N');
        if ($weekday > 1) {
            $monday->modify('-' . ($weekday - 1) . ' days');
        }

        return $monday;
    }

    /**
     * CSS-Klasse für modulbezogene Pastell-Färbung (z. B. MED-DEMO-009 → mrd-mod-9).
     */
    public static function moduleCssClass(string $title): string
    {
        if (preg_match('/MED-DEMO-(\d+)/i', $title, $matches)) {
            $num = (int) $matches[1];

            return 'mrd-mod-' . ((($num - 1) % 12) + 1);
        }

        if (preg_match('/\[([A-Z]{2,4})\]/', $title, $matches)) {
            $bucket = crc32(strtoupper($matches[1])) % 12 + 1;

            return 'mrd-mod-' . $bucket;
        }

        return 'mrd-mod-default';
    }

    /**
     * @return array{booking: ResourceBooking, begin: DateTime, end: DateTime, title: string}|null
     */
    public static function resolveEvent(Room $room, string $event_key): ?array
    {
        $parts = explode('~', $event_key, 2);
        if (count($parts) !== 2) {
            return null;
        }

        [$booking_id, $begin_ts] = $parts;
        $begin_ts = (int) $begin_ts;
        if ($booking_id === '' || $begin_ts <= 0) {
            return null;
        }

        $booking = ResourceBooking::find($booking_id);
        if (!$booking || $booking->resource_id !== $room->id) {
            return null;
        }

        $range_begin = new DateTime();
        $range_begin->setTimestamp($begin_ts);
        $range_end = (clone $range_begin)->modify('+1 day');

        foreach ($booking->getEventDataForTimeRange($range_begin, $range_end) as $event) {
            $event_begin = $event->begin instanceof DateTime
                ? $event->begin
                : new DateTime($event->begin);
            if ($event_begin->getTimestamp() !== $begin_ts) {
                continue;
            }

            $event_end = $event->end instanceof DateTime
                ? $event->end
                : new DateTime($event->end);

            $title = trim((string) ($event->title ?? ''));
            if ($title === '') {
                $title = trim((string) $booking->description) ?: _('Belegt');
            }

            return [
                'booking' => $booking,
                'begin'   => $event_begin,
                'end'     => $event_end,
                'title'   => $title,
            ];
        }

        return null;
    }
}
