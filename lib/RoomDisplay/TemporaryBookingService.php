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
 * Temporäre Raumbuchungen am selben Tag (1–8 h), 5-Minuten-Raster.
 */
final class TemporaryBookingService
{
    private const MINUTE_STEP = 5;

    private Room $room;

    public function __construct(Room $room)
    {
        $this->room = $room;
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
    public function create(User $user, DateTime $begin, DateTime $end, string $comment = ''): array
    {
        $begin = self::roundToFiveMinutes($begin);
        $end   = self::roundToFiveMinutes($end);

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

        if ($begin->format('Y-m-d') !== $end->format('Y-m-d')) {
            throw new InvalidArgumentException(
                _('Buchungen sind nur innerhalb eines Kalendertages möglich (keine tagübergreifenden Reservierungen).')
            );
        }

        $span_seconds = $end->getTimestamp() - $begin->getTimestamp();
        $min_hours    = max(1, (int) (Config::get()->MOSES_TEMP_BOOKING_MIN_HOURS ?: 1));
        $max_hours    = max($min_hours, (int) (Config::get()->MOSES_TEMP_BOOKING_MAX_HOURS ?: 8));

        if ($span_seconds < $min_hours * 3600) {
            throw new InvalidArgumentException(
                sprintf(
                    _('Die Mindestdauer beträgt %u Stunde(n).'),
                    $min_hours
                )
            );
        }

        if ($span_seconds > $max_hours * 3600) {
            throw new InvalidArgumentException(
                sprintf(
                    _('Buchungen dürfen höchstens %u Stunden dauern.'),
                    $max_hours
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
