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
        string $contactPhone = '',
        string $party = '',
        bool $openForOthers = false,
        bool $undisturbed = false
    ): array {
        if (!KioskBookingPolicy::isEnabled()) {
            throw new InvalidArgumentException(
                _('Temporäre Buchungen am Kiosk sind derzeit deaktiviert.')
            );
        }

        $purpose      = trim($purpose);
        $contactEmail = trim($contactEmail);
        $contactPhone = trim($contactPhone);

        $this->validateContact($purpose, $contactEmail, $contactPhone, $party);
        $description = $this->displayDescription($purpose, $party, $openForOthers, $undisturbed);

        $begin = self::roundToFiveMinutes($begin);
        $end   = self::roundToFiveMinutes($end);

        $this->validateSpan($begin, $end);
        $this->assertNoOverlap($begin, $end);

        $token = bin2hex(random_bytes(16));
        $internalComment = $this->buildInternalComment($contactEmail, $contactPhone, $token);

        $bookingId = KioskBookingWriter::insert(
            $this->room,
            $begin,
            $end,
            $description,
            $internalComment
        );

        $booking = ResourceBooking::find($bookingId);
        if (!$booking) {
            KioskBookingWriter::remove($bookingId, $this->room->id);
            throw new InvalidArgumentException(
                _('Die Buchung konnte nicht bestätigt werden.')
            );
        }

        $mode = 'booking';
        try {
            $this->sendConfirmationMail(
                $booking,
                $begin,
                $end,
                $contactEmail,
                $token,
                $purpose,
                $party,
                $openForOthers,
                $undisturbed
            );
        } catch (\Throwable $e) {
            $mode = 'booking_nomail';
        }

        return [
            'mode'    => $mode,
            'id'      => $bookingId,
            'message' => $mode === 'booking'
                ? _('Die Buchung wurde angelegt. Die Bestätigung geht an die angegebene E-Mail.')
                : _('Die Buchung wurde gespeichert. Die Bestätigungsmail konnte nicht verschickt werden.'),
        ];
    }

    /**
     * Kommende Kiosk-Buchungen dieses Raums, ohne Kontaktdaten.
     *
     * @return list<array{key: string, label: string}>
     */
    public function upcomingKioskBookings(): array
    {
        $rows = \DBManager::get()->fetchAll(
            'SELECT id, description, begin, end
             FROM resource_bookings
             WHERE resource_id = ?
               AND internal_comment LIKE ?
               AND end >= ?
             ORDER BY begin ASC',
            [
                $this->room->id,
                self::INTERNAL_COMMENT_PREFIX . '%',
                time(),
            ]
        );

        $items = [];
        foreach ($rows as $row) {
            $begin = (new DateTime())->setTimestamp((int) $row['begin']);
            $end = (new DateTime())->setTimestamp((int) $row['end']);
            $title = trim((string) $row['description']);
            if ($title === '') {
                $title = _('Temporäre Buchung');
            }
            $items[] = [
                'key'   => $row['id'] . '~' . $begin->getTimestamp(),
                'label' => sprintf(
                    '%s, %s–%s — %s',
                    $begin->format('d.m.Y'),
                    $begin->format('H:i'),
                    $end->format('H:i'),
                    $title
                ),
            ];
        }

        return $items;
    }

    public function cancel(string $eventKey, string $email, string $phone = ''): void
    {
        $resolved = RoomScheduleService::resolveEvent($this->room, $eventKey);
        if (!$resolved || !self::isKioskBooking($resolved['booking'])) {
            throw new InvalidArgumentException(
                _('Diese Buchung kann hier nicht storniert werden.')
            );
        }

        $email = trim($email);
        $phone = trim($phone);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException(
                _('Bitte geben Sie eine gültige E-Mail-Adresse an.')
            );
        }
        if ($phone !== '') {
            $digits = preg_replace('/\D+/', '', $phone) ?? '';
            if (strlen($digits) < 6) {
                throw new InvalidArgumentException(
                    _('Bitte geben Sie eine gültige Handynummer an oder lassen Sie das Feld leer.')
                );
            }
        }

        $stored = self::parseContact($resolved['booking']);
        if ($stored['email'] === '' || strcasecmp($stored['email'], $email) !== 0) {
            throw new InvalidArgumentException(
                _('Die E-Mail-Adresse passt nicht zu dieser Buchung.')
            );
        }

        $this->sendCancellationMail($resolved, $email, $phone);
        KioskBookingWriter::remove((string) $resolved['booking']->id, $this->room->id);
    }

    public function cancelByToken(string $token): void
    {
        $booking = self::findByCancelToken($token);
        if (!$booking || (string) $booking->resource_id !== $this->room->id || !self::isKioskBooking($booking)) {
            throw new InvalidArgumentException(
                _('Dieser Stornierungslink ist nicht mehr gültig.')
            );
        }

        $contact = self::parseContact($booking);
        $begin = (new DateTime())->setTimestamp((int) $booking->begin);
        $end = (new DateTime())->setTimestamp((int) $booking->end);
        $resolved = [
            'booking' => $booking,
            'begin'   => $begin,
            'end'     => $end,
            'title'   => trim((string) $booking->description) ?: _('Temporäre Buchung'),
        ];
        $this->sendCancellationMail($resolved, $contact['email'], $contact['phone']);
        KioskBookingWriter::remove((string) $booking->id, $this->room->id);
    }

    public static function findByCancelToken(string $token): ?ResourceBooking
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return null;
        }

        $row = \DBManager::get()->fetchOne(
            'SELECT id FROM resource_bookings
             WHERE internal_comment LIKE ?
               AND internal_comment LIKE ?
             LIMIT 1',
            [
                self::INTERNAL_COMMENT_PREFIX . '%',
                '%TOKEN:' . $token . '%',
            ]
        );
        if (!$row || empty($row['id'])) {
            return null;
        }

        $booking = ResourceBooking::find($row['id']);

        return $booking instanceof ResourceBooking ? $booking : null;
    }

    /**
     * @param array{booking: ResourceBooking, begin: DateTime, end: DateTime, title: string} $resolved
     */
    private function sendCancellationMail(array $resolved, string $email, string $phone): void
    {
        $begin = $resolved['begin'];
        $end = $resolved['end'];
        $purpose = trim((string) $resolved['booking']->description);
        $lines = [
            _('Die Raumbuchung wurde storniert.'),
            '',
            _('Raum') . ': ' . $this->placeLabel(),
            _('Zeit') . ': ' . $begin->format('d.m.Y H:i') . '–' . $end->format('H:i'),
            _('Zweck') . ': ' . $purpose,
        ];
        if ($phone !== '') {
            $lines[] = _('Handynummer') . ': ' . $phone;
        }
        $lines[] = '';
        $lines[] = _('Die Buchung ist aus dem Raumplan entfernt.');

        $mail = new \StudipMail();
        $this->applySender($mail);
        $mail->setSubject($this->mailSubject('Stornierung', $purpose, $begin, $end));
        $mail->addRecipient($email);
        $mail->setBodyText(implode("\n", $lines));

        $copy = trim((string) (Config::get()->MOSES_KIOSK_CANCEL_EMAIL ?? ''));
        if ($copy !== '' && strcasecmp($copy, $email) !== 0 && filter_var($copy, FILTER_VALIDATE_EMAIL)) {
            $mail->addRecipient($copy, '', 'Cc');
        }

        try {
            $sent = $mail->send();
        } catch (\Throwable $e) {
            throw new InvalidArgumentException(
                _('Die Stornierung konnte nicht per E-Mail versendet werden. Die Buchung bleibt bestehen.')
            );
        }

        if ($sent !== true) {
            throw new InvalidArgumentException(
                _('Die Stornierung konnte nicht per E-Mail versendet werden. Die Buchung bleibt bestehen.')
            );
        }
    }

    private function sendConfirmationMail(
        ResourceBooking $booking,
        DateTime $begin,
        DateTime $end,
        string $email,
        string $token,
        string $purpose,
        string $party,
        bool $openForOthers,
        bool $undisturbed
    ): void {
        $link = $this->absoluteCancelUrl($token);
        $icsLink = self::icsLink(
            (string) $this->room->id,
            EventDetailBuilder::eventKey($booking, $begin)
        );
        $when = $begin->format('d.m.Y H:i') . '–' . $end->format('H:i');
        $lines = [
            _('Raum') . ': ' . $this->placeLabel(),
            _('Zeit') . ': ' . $when,
            _('Zweck') . ': ' . $purpose,
            _('Art') . ': ' . $this->partyLabel($party),
            _('Zusätzliche Teilnehmer erwünscht') . ': ' . ($openForOthers ? _('ja') : _('nein')),
            _('Ungestört lernen') . ': ' . ($undisturbed ? _('ja') : _('nein')),
            '',
            _('Termin im Browser öffnen:'),
            $icsLink,
            '',
            _('Im Anhang liegt die Buchung zusätzlich als Kalenderdatei (buchung.ics).'),
            '',
            _('Stundenplanänderungen haben immer Vorrang.'),
            '',
            _('Wenn Sie die Buchung stornieren wollen, bitte folgenden Link aufrufen:'),
            $link,
        ];
        $html = '<p>'
            . htmlspecialchars(_('Raum') . ': ' . $this->placeLabel(), ENT_QUOTES, 'UTF-8') . '<br>'
            . htmlspecialchars(_('Zeit') . ': ' . $when, ENT_QUOTES, 'UTF-8') . '<br>'
            . htmlspecialchars(_('Zweck') . ': ' . $purpose, ENT_QUOTES, 'UTF-8') . '<br>'
            . htmlspecialchars(_('Art') . ': ' . $this->partyLabel($party), ENT_QUOTES, 'UTF-8') . '<br>'
            . htmlspecialchars(_('Zusätzliche Teilnehmer erwünscht') . ': ' . ($openForOthers ? _('ja') : _('nein')), ENT_QUOTES, 'UTF-8') . '<br>'
            . htmlspecialchars(_('Ungestört lernen') . ': ' . ($undisturbed ? _('ja') : _('nein')), ENT_QUOTES, 'UTF-8')
            . '</p>'
            . '<p>' . htmlspecialchars(_('Termin im Browser öffnen:'), ENT_QUOTES, 'UTF-8')
            . '<br><a href="' . htmlspecialchars($icsLink, ENT_QUOTES, 'UTF-8') . '">'
            . htmlspecialchars($icsLink, ENT_QUOTES, 'UTF-8') . '</a></p>'
            . '<p>' . htmlspecialchars(_('Im Anhang liegt die Buchung zusätzlich als Kalenderdatei (buchung.ics).'), ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p style="font-size:18px;font-weight:700;margin:16px 0;">'
            . htmlspecialchars(_('Stundenplanänderungen haben immer Vorrang.'), ENT_QUOTES, 'UTF-8')
            . '</p>'
            . '<p>' . htmlspecialchars(_('Wenn Sie die Buchung stornieren wollen, bitte folgenden Link aufrufen:'), ENT_QUOTES, 'UTF-8')
            . '<br><a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">'
            . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '</a></p>';

        $mail = new \StudipMail();
        $this->applySender($mail);
        $mail->setSubject($this->mailSubject('Buchung', $purpose, $begin, $end));
        $mail->addRecipient($email);
        $mail->setBodyText(implode("\n", $lines));
        $mail->setBodyHtml($html);
        $mail->addDataAttachment(
            IcsExporter::build($this->room, $booking, $begin, $end, $purpose),
            'buchung.ics',
            'text/calendar'
        );

        $copy = trim((string) (Config::get()->MOSES_KIOSK_CANCEL_EMAIL ?? ''));
        if ($copy !== '' && strcasecmp($copy, $email) !== 0 && filter_var($copy, FILTER_VALIDATE_EMAIL)) {
            $mail->addRecipient($copy, '', 'Cc');
        }

        if ($mail->send() !== true) {
            throw new InvalidArgumentException(
                _('Die Bestätigung konnte nicht per E-Mail versendet werden.')
            );
        }
    }

    private function applySender(\StudipMail $mail): void
    {
        $from = trim((string) (Config::get()->MOSES_KIOSK_MAIL_FROM ?? ''));
        if ($from !== '' && filter_var($from, FILTER_VALIDATE_EMAIL)) {
            $mail->setSenderEmail($from);
            $mail->setSenderName(_('Raumplan Medizinische Fakultät'));
        }

        $reply = trim((string) (Config::get()->MOSES_KIOSK_CANCEL_EMAIL ?? ''));
        if ($reply !== '' && filter_var($reply, FILTER_VALIDATE_EMAIL)) {
            $mail->setReplyToEmail($reply);
        }
    }

    public static function publicBaseUrl(): string
    {
        $configured = '';
        if (class_exists(Config::class)) {
            $configured = trim((string) (Config::get()->MOSES_KIOSK_PUBLIC_URL ?? ''));
        }
        if ($configured === '') {
            $configured = trim((string) (getenv('MOSES_KIOSK_PUBLIC_URL') ?: ''));
        }
        if (!preg_match('#^https://#i', $configured)) {
            $configured = 'https://demeda-dev01.med.uni-augsburg.de:8010';
        }

        return rtrim($configured, '/');
    }

    public static function cancelLink(string $token): string
    {
        return self::publicBaseUrl() . '/plugins.php/mosesconnector/room_display/cancel_link/' . rawurlencode($token);
    }

    public static function icsLink(string $roomId, string $eventKey): string
    {
        return self::publicBaseUrl()
            . '/plugins.php/mosesconnector/room_display/ics/'
            . rawurlencode($roomId) . '/'
            . rawurlencode($eventKey);
    }

    private function absoluteCancelUrl(string $token): string
    {
        return self::cancelLink($token);
    }

    private function placeLabel(): string
    {
        $building = $this->room->building ? trim((string) $this->room->building->name) : '';
        $room = trim((string) $this->room->name);
        if ($building !== '') {
            return $building . ' Raum ' . $room;
        }

        return 'Raum ' . $room;
    }

    private function partyLabel(string $party): string
    {
        return $party === 'gruppe' ? _('Lerngruppe') : _('Einzelperson');
    }

    private function displayDescription(string $purpose, string $party, bool $openForOthers, bool $undisturbed): string
    {
        $parts = [$this->partyLabel($party)];
        if ($openForOthers) {
            $parts[] = _('weitere Teilnehmer willkommen');
        }
        if ($undisturbed) {
            $parts[] = _('ungestört');
        }

        return $purpose . ' · ' . implode(', ', $parts);
    }

    private function mailSubject(string $prefix, string $purpose, DateTime $begin, DateTime $end): string
    {
        return sprintf(
            '%s %s, %s, %s %s–%s',
            $prefix,
            $this->placeLabel(),
            $purpose,
            $begin->format('d.m.Y'),
            $begin->format('H:i'),
            $end->format('H:i')
        );
    }

    private function validateContact(string $purpose, string $contactEmail, string $contactPhone, string $party = ''): void
    {
        if ($party !== 'einzel' && $party !== 'gruppe') {
            throw new InvalidArgumentException(
                _('Bitte geben Sie an, ob eine Einzelperson oder eine Lerngruppe bucht.')
            );
        }

        if (mb_strlen($purpose) < 3) {
            throw new InvalidArgumentException(
                _('Bitte geben Sie einen Zweck oder Kommentar an (mindestens 3 Zeichen).')
            );
        }

        if ($contactEmail === '' || !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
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

    private function buildInternalComment(string $contactEmail, string $contactPhone, string $token): string
    {
        return self::INTERNAL_COMMENT_PREFIX
            . ' | ' . $this->formatContactLine($contactEmail, $contactPhone)
            . ' | TOKEN:' . $token;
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

        if (preg_match('/E-Mail:\s*([^\/|]+)/u', $comment, $matches)) {
            $email = trim($matches[1]);
        }
        if (preg_match('/Tel\.:\s*([^|]+)/u', $comment, $matches)) {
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
