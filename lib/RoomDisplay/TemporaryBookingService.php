<?php
namespace MosesConnector\RoomDisplay;

use Config;
use DateTime;
use InvalidArgumentException;
use ResourceBooking;
use ResourceBookingOverlapException;
use Room;
use User;

/**
 * Temporäre Raumbuchungen (1–7 Tage) bzw. Raumanfragen.
 * Überschneidungen mit bestehenden Belegungen (z. B. Moses-Import) werden abgelehnt.
 */
final class TemporaryBookingService
{
    private Room $room;

    public function __construct(Room $room)
    {
        $this->room = $room;
    }

    /**
     * @return array{mode: string, id: string, message: string}
     */
    public function create(User $user, DateTime $begin, DateTime $end, string $comment = ''): array
    {
        $this->validateSpan($begin, $end);
        $this->assertNoOverlap($begin, $end);

        if ($this->room->userHasBookingRights($user)) {
            try {
                $booking = $this->room->createBooking(
                    $user,
                    null,
                    [
                        [
                            'begin' => $begin,
                            'end'   => $end,
                        ],
                    ],
                    null,
                    0,
                    null,
                    0,
                    $comment !== '' ? $comment : _('Temporäre Buchung'),
                    '',
                    ResourceBooking::TYPE_RESERVATION,
                    false
                );
            } catch (ResourceBookingOverlapException $e) {
                throw new InvalidArgumentException(
                    _('Der gewählte Zeitraum überschneidet sich mit einer bestehenden Belegung '
                        . '(z. B. Moses-Termin). Bitte einen anderen Zeitraum wählen.'),
                    0,
                    $e
                );
            }

            return [
                'mode'    => 'booking',
                'id'      => $booking->id,
                'message' => _('Die temporäre Buchung wurde angelegt.'),
            ];
        }

        if (!$this->room->requestable) {
            throw new InvalidArgumentException(
                _('Für diesen Raum sind weder Buchungen noch Anfragen möglich.')
            );
        }

        if (!$this->room->userHasRequestRights($user)) {
            throw new InvalidArgumentException(
                _('Sie sind nicht berechtigt, diesen Raum anzufragen.')
            );
        }

        $request = $this->room->createSimpleRequest(
            $user,
            $begin,
            $end,
            $comment !== '' ? $comment : _('Temporäre Raumanfrage'),
            0,
            0,
            $comment !== '' ? $comment : _('Temporäre Buchung')
        );

        return [
            'mode'    => 'request',
            'id'      => $request->id,
            'message' => _('Die Raumanfrage wurde eingereicht und wartet auf Freigabe.'),
        ];
    }

    private function assertNoOverlap(DateTime $begin, DateTime $end): void
    {
        if (!$this->room->isAvailable($begin, $end)) {
            throw new InvalidArgumentException(
                _('Der gewählte Zeitraum überschneidet sich mit einer bestehenden Belegung '
                    . '(z. B. Moses-Termin). Bitte einen anderen Zeitraum wählen.')
            );
        }

        $overlapping = ResourceBooking::findByResourceAndTimeRanges(
            $this->room,
            [
                [
                    'begin' => $begin->getTimestamp(),
                    'end'   => $end->getTimestamp(),
                ],
            ],
            [
                ResourceBooking::TYPE_NORMAL,
                ResourceBooking::TYPE_RESERVATION,
                ResourceBooking::TYPE_LOCK,
            ]
        );

        if ($overlapping) {
            throw new InvalidArgumentException(
                _('Der gewählte Zeitraum überschneidet sich mit einer bestehenden Belegung '
                    . '(z. B. Moses-Termin). Bitte einen anderen Zeitraum wählen.')
            );
        }
    }

    private function validateSpan(DateTime $begin, DateTime $end): void
    {
        if ($begin >= $end) {
            throw new InvalidArgumentException(
                _('Das Ende muss nach dem Beginn liegen.')
            );
        }

        $span_seconds = $end->getTimestamp() - $begin->getTimestamp();
        $max_days     = max(1, (int) (Config::get()->MOSES_TEMP_BOOKING_MAX_DAYS ?: 7));
        $min_days     = max(1, (int) (Config::get()->MOSES_TEMP_BOOKING_MIN_DAYS ?: 1));
        $max_seconds  = $max_days * 86400;

        if ($span_seconds > $max_seconds) {
            throw new InvalidArgumentException(
                sprintf(
                    _('Buchungen dürfen höchstens %u Tage dauern.'),
                    $max_days
                )
            );
        }

        $min_minutes = (int) (Config::get()->RESOURCES_MIN_BOOKING_TIME ?: 15);
        if ($span_seconds < $min_minutes * 60) {
            throw new InvalidArgumentException(
                sprintf(
                    _('Die Mindestdauer beträgt %u Minuten.'),
                    $min_minutes
                )
            );
        }

        if ($min_days > 0 && $span_seconds < $min_days * 86400) {
            throw new InvalidArgumentException(
                sprintf(
                    _('Temporäre Buchungen müssen mindestens %u Tag(e) dauern.'),
                    $min_days
                )
            );
        }
    }
}
