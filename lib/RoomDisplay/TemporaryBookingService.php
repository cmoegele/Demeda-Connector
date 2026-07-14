<?php
namespace MosesConnector\RoomDisplay;

use Config;
use DateTime;
use InvalidArgumentException;
use ResourceBooking;
use Room;

/**
 * Temporäre Raumbuchungen am selben Tag (15 Min.–8 h), 5-Minuten-Raster — anonym am Kiosk.
 */
final class TemporaryBookingService
{
    private const MINUTE_STEP = 5;
    public const INTERNAL_COMMENT_PREFIX = 'Kiosk temporäre Buchung';
    private const ABSOLUTE_MIN_MINUTES = 15;

    private Room $room;

    public function __construct(Room $room)
    {
        $this->room = $room;
    }

    public static function minDurationMinutes(): int
    {
        $configured = Config::get()->MOSES_TEMP_BOOKING_MIN_MINUTES;
        if ($configured !== null && $configured !== '') {
            return max(self::ABSOLUTE_MIN_MINUTES, (int) $configured);
        }

        $legacy_hours = (int) (Config::get()->MOSES_TEMP_BOOKING_MIN_HOURS ?: 0);

        return max(self::ABSOLUTE_MIN_MINUTES, $legacy_hours * 60);
    }

    public static function maxDurationMinutes(): int
    {
        $max_hours = max(1, (int) (Config::get()->MOSES_TEMP_BOOKING_MAX_HOURS ?: 8));

        return max(self::minDurationMinutes(), $max_hours * 60);
    }

    public static function durationRangeLabel(): string
    {
        $min = self::minDurationMinutes();
        $max_hours = max(1, (int) (Config::get()->MOSES_TEMP_BOOKING_MAX_HOURS ?: 8));

        if ($min < 60) {
            return sprintf(_('%u Minuten bis %u Stunden'), $min, $max_hours);
        }

        return sprintf(_('%u bis %u Stunden'), (int) ($min / 60), $max_hours);
    }

    private static function formatDurationMinutes(int $minutes): string
    {
        if ($minutes < 60) {
            return sprintf(_('%u Minuten'), $minutes);
        }

        if ($minutes % 60 === 0) {
            return sprintf(_('%u Stunde(n)'), (int) ($minutes / 60));
        }

        return sprintf(_('%u Minuten'), $minutes);
    }

    public static function roundToFiveMinutes(DateTime $dateTime): DateTime
    {
        $rounded = clone $dateTime;
        $total   = (int) $rounded->format('G') * 60 + (int) $rounded->format('i');
        $snapped = (int) (round($total / self::MINUTE_STEP) * self::MINUTE_STEP);
        $snapped = max(0, min(23 * 60 + 55, $snapped));
        $rounded->setTime(intdiv($snapped, 60), $snapped % 60, 0);

        return $rounded;
    }

    /**
     * @return array{mode: string, id: string, message: string}
     */
    public function create(
        DateTime $begin,
        DateTime $end,
        string $purpose,
        string $contactEmail = '',
        string $contactPhone = ''
    ): array {
        if (!KioskBookingPolicy::isEnabled()) {
            throw new InvalidArgumentException(
                _('Temporäre Buchungen am Kiosk sind derzeit deaktiviert.')
            );
        }

        $purpose      = trim($purpose);
        $contactEmail = trim($contactEmail);
        $contactPhone = trim($contactPhone);

        $this->validateContact($purpose, $contactEmail, $contactPhone);

        $begin = self::roundToFiveMinutes($begin);
        $end   = self::roundToFiveMinutes($end);

        $this->validateSpan($begin, $end);
        $this->assertNoOverlap($begin, $end);

        $internalComment = $this->buildInternalComment($contactEmail, $contactPhone);

        $bookingId = KioskBookingWriter::insert(
            $this->room,
            $begin,
            $end,
            $purpose,
            $internalComment
        );

        return [
            'mode'    => 'booking',
            'id'      => $bookingId,
            'message' => _('Die temporäre Buchung wurde angelegt.'),
        ];
    }

    private function validateContact(string $purpose, string $contactEmail, string $contactPhone): void
    {
        if (mb_strlen($purpose) < 3) {
            throw new InvalidArgumentException(
                _('Bitte geben Sie einen Zweck oder Kommentar an (mindestens 3 Zeichen).')
            );
        }

        if ($contactEmail === '' && $contactPhone === '') {
            throw new InvalidArgumentException(
                _('Bitte geben Sie eine Kontakt-E-Mail oder eine Handynummer an.')
            );
        }

        if ($contactEmail !== '' && !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException(
                _('Bitte geben Sie eine gültige E-Mail-Adresse an.')
            );
        }

        if ($contactPhone !== '') {
            $digits = preg_replace('/\D+/', '', $contactPhone) ?? '';
            if (strlen($digits) < 6) {
                throw new InvalidArgumentException(
                    _('Bitte geben Sie eine gültige Handynummer an.')
                );
            }
        }
    }

    private function buildInternalComment(string $contactEmail, string $contactPhone): string
    {
        return self::INTERNAL_COMMENT_PREFIX . ' | ' . $this->formatContactLine($contactEmail, $contactPhone);
    }

    private function formatContactLine(string $contactEmail, string $contactPhone): string
    {
        $parts = [];
        if ($contactEmail !== '') {
            $parts[] = 'E-Mail: ' . $contactEmail;
        }
        if ($contactPhone !== '') {
            $parts[] = 'Tel.: ' . $contactPhone;
        }

        return implode(' / ', $parts);
    }

    public static function isKioskBooking(ResourceBooking $booking): bool
    {
        return str_starts_with(
            trim((string) $booking->internal_comment),
            self::INTERNAL_COMMENT_PREFIX
        );
    }

    /**
     * @return array{email: string, phone: string}
     */
    public static function parseContact(ResourceBooking $booking): array
    {
        $comment = (string) $booking->internal_comment;
        $email   = '';
        $phone   = '';

        if (preg_match('/E-Mail:\s*([^\/]+)/u', $comment, $matches)) {
            $email = trim($matches[1]);
        }
        if (preg_match('/Tel\.:\s*(.+)$/u', $comment, $matches)) {
            $phone = trim($matches[1]);
        }

        return [
            'email' => $email,
            'phone' => $phone,
        ];
    }

    public static function contactQrPayload(ResourceBooking $booking): ?string
    {
        if (!self::isKioskBooking($booking)) {
            return null;
        }

        $contact = self::parseContact($booking);
        if ($contact['email'] === '' && $contact['phone'] === '') {
            return null;
        }

        $lines = [
            'BEGIN:VCARD',
            'VERSION:3.0',
            'FN:Kiosk-Raumbuchung',
        ];

        if ($contact['email'] !== '') {
            $lines[] = 'EMAIL:' . $contact['email'];
        }
        if ($contact['phone'] !== '') {
            $lines[] = 'TEL;TYPE=CELL:' . $contact['phone'];
        }

        $lines[] = 'END:VCARD';

        return implode("\n", $lines);
    }

    /**
     * @return string[]
     */
    private function findConflicts(DateTime $begin, DateTime $end): array
    {
        $range_begin = (clone $begin)->setTime(0, 0, 0);
        $range_end   = (clone $end)->setTime(23, 59, 59);
        $begin_ts    = $begin->getTimestamp();
        $end_ts      = $end->getTimestamp();

        $bookings = ResourceBooking::findByResourceAndTimeRanges(
            $this->room,
            [
                [
                    'begin' => $range_begin->getTimestamp(),
                    'end'   => $range_end->getTimestamp(),
                ],
            ],
            [
                ResourceBooking::TYPE_NORMAL,
                ResourceBooking::TYPE_RESERVATION,
                ResourceBooking::TYPE_LOCK,
            ]
        );

        $conflicts = [];
        foreach ($bookings as $booking) {
            foreach ($booking->getEventDataForTimeRange($range_begin, $range_end) as $event) {
                $event_begin = $event->begin instanceof DateTime
                    ? $event->begin
                    : new DateTime($event->begin);
                $event_end = $event->end instanceof DateTime
                    ? $event->end
                    : new DateTime($event->end);

                $slot_begin = $event_begin->getTimestamp();
                $slot_end   = $event_end->getTimestamp();

                if ($slot_begin >= $end_ts || $slot_end <= $begin_ts) {
                    continue;
                }

                $title = trim((string) ($event->title ?? ''));
                if ($title === '') {
                    $title = trim((string) $booking->description);
                }
                if ($title === '') {
                    $title = _('Belegt');
                }

                $label = sprintf(
                    '%s (%s–%s)',
                    $title,
                    $event_begin->format('H:i'),
                    $event_end->format('H:i')
                );
                $conflicts[$label] = $label;
            }
        }

        return array_values($conflicts);
    }

    private function overlapMessage(DateTime $begin, DateTime $end): string
    {
        $conflicts = $this->findConflicts($begin, $end);
        if ($conflicts) {
            return sprintf(
                _('Der gewählte Zeitraum ist bereits belegt: %s'),
                implode('; ', $conflicts)
            );
        }

        return _('Der gewählte Zeitraum überschneidet sich mit einer bestehenden Belegung. '
            . 'Bitte einen anderen Zeitraum wählen.');
    }

    private function assertNoOverlap(DateTime $begin, DateTime $end): void
    {
        if (!$this->room->isAvailable($begin, $end)) {
            throw new InvalidArgumentException($this->overlapMessage($begin, $end));
        }

        $conflicts = $this->findConflicts($begin, $end);
        if ($conflicts) {
            throw new InvalidArgumentException($this->overlapMessage($begin, $end));
        }
    }

    private function validateSpan(DateTime $begin, DateTime $end): void
    {
        if ($begin >= $end) {
            throw new InvalidArgumentException(
                _('Das Ende muss nach dem Beginn liegen.')
            );
        }

        if ($begin->format('Y-m-d') !== $end->format('Y-m-d')) {
            throw new InvalidArgumentException(
                _('Buchungen sind nur innerhalb eines Kalendertages möglich (keine tagübergreifenden Reservierungen).')
            );
        }

        $span_seconds = $end->getTimestamp() - $begin->getTimestamp();
        $min_minutes  = self::minDurationMinutes();
        $max_minutes  = self::maxDurationMinutes();
        $span_minutes = (int) round($span_seconds / 60);

        if ($span_minutes < $min_minutes) {
            throw new InvalidArgumentException(
                sprintf(
                    _('Die Mindestdauer beträgt %s.'),
                    self::formatDurationMinutes($min_minutes)
                )
            );
        }

        if ($span_minutes > $max_minutes) {
            throw new InvalidArgumentException(
                sprintf(
                    _('Buchungen dürfen höchstens %s dauern.'),
                    self::formatDurationMinutes($max_minutes)
                )
            );
        }

        foreach ([$begin, $end] as $point) {
            $minute = (int) $point->format('i');
            if ($minute % self::MINUTE_STEP !== 0) {
                throw new InvalidArgumentException(
                    sprintf(
                        _('Zeiten müssen in %u-Minuten-Schritten gewählt werden.'),
                        self::MINUTE_STEP
                    )
                );
            }
        }
    }
}
