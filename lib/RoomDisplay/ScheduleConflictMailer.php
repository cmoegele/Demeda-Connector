<?php
namespace MosesConnector\RoomDisplay;

use Config;
use DateTime;
use DateTimeZone;
use Throwable;

/**
 * Hinweis, wenn ein neuer Moses-Termin eine bestehende Kiosk-Buchung überschneidet.
 * Die Buchung bleibt stehen.
 */
final class ScheduleConflictMailer
{
    /**
     * @param array<int, array{
     *   kiosk_id: string,
     *   purpose: string,
     *   internal_comment: string,
     *   room_name: string,
     *   building_name: string,
     *   begin: int,
     *   end: int,
     *   lectures: array<int, array{id: string, title: string, begin: int, end: int}>
     * }> $conflicts
     * @return array{mailed: int, failed: int, sent_keys: array<int, string>}
     */
    public function send(array $conflicts): array
    {
        $sentKeys = [];
        $failed = 0;
        $mailed = 0;

        foreach ($conflicts as $conflict) {
            $email = $this->emailFromComment((string) $conflict['internal_comment']);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $failed++;
                continue;
            }

            try {
                $this->sendOne($conflict, $email);
                $mailed++;
                foreach ($conflict['lectures'] as $lecture) {
                    $sentKeys[] = $conflict['kiosk_id'] . '|' . $lecture['id'];
                }
            } catch (Throwable $e) {
                $failed++;
            }
        }

        return [
            'mailed' => $mailed,
            'failed' => $failed,
            'sent_keys' => $sentKeys,
        ];
    }

    /**
     * @param array{
     *   kiosk_id: string,
     *   purpose: string,
     *   internal_comment: string,
     *   room_name: string,
     *   building_name: string,
     *   begin: int,
     *   end: int,
     *   lectures: array<int, array{id: string, title: string, begin: int, end: int}>
     * } $conflict
     */
    private function sendOne(array $conflict, string $email): void
    {
        $zone = new DateTimeZone('Europe/Berlin');
        $begin = (new DateTime('@' . $conflict['begin']))->setTimezone($zone);
        $end = (new DateTime('@' . $conflict['end']))->setTimezone($zone);
        $place = $this->placeLabel((string) $conflict['building_name'], (string) $conflict['room_name']);
        $purpose = trim((string) $conflict['purpose']);
        $when = $begin->format('d.m.Y H:i') . '–' . $end->format('H:i');
        $token = $this->tokenFromComment((string) $conflict['internal_comment']);
        $link = $token !== '' ? TemporaryBookingService::cancelLink($token) : '';

        $lectureLines = [];
        $lectureHtml = '';
        foreach ($conflict['lectures'] as $lecture) {
            $lectureBegin = (new DateTime('@' . $lecture['begin']))->setTimezone($zone);
            $lectureEnd = (new DateTime('@' . $lecture['end']))->setTimezone($zone);
            $title = trim((string) $lecture['title']) !== '' ? trim((string) $lecture['title']) : 'Stundenplan';
            $slot = $lectureBegin->format('d.m.Y H:i') . '–' . $lectureEnd->format('H:i');
            $lectureLines[] = '- ' . $title . ', ' . $slot;
            $lectureHtml .= '<li>' . htmlspecialchars($title . ', ' . $slot, ENT_QUOTES, 'UTF-8') . '</li>';
        }

        $lines = [
            'Eine Stundenplanänderung überschneidet sich mit Ihrer Buchung.',
            '',
            'Raum: ' . $place,
            'Ihre Zeit: ' . $when,
            'Zweck: ' . $purpose,
            '',
            'Neuer Termin:',
            ...$lectureLines,
            '',
            'Stundenplanänderungen haben immer Vorrang.',
            'Ihre Buchung bleibt im Plan, bis Sie sie stornieren.',
        ];
        if ($link !== '') {
            $lines[] = '';
            $lines[] = 'Wenn Sie die Buchung stornieren wollen, bitte folgenden Link aufrufen:';
            $lines[] = $link;
        }

        $html = '<p>' . htmlspecialchars('Eine Stundenplanänderung überschneidet sich mit Ihrer Buchung.', ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>'
            . htmlspecialchars('Raum: ' . $place, ENT_QUOTES, 'UTF-8') . '<br>'
            . htmlspecialchars('Ihre Zeit: ' . $when, ENT_QUOTES, 'UTF-8') . '<br>'
            . htmlspecialchars('Zweck: ' . $purpose, ENT_QUOTES, 'UTF-8')
            . '</p>'
            . '<p>Neuer Termin:</p><ul>' . $lectureHtml . '</ul>'
            . '<p style="font-size:18px;font-weight:700;margin:16px 0;">'
            . htmlspecialchars('Stundenplanänderungen haben immer Vorrang.', ENT_QUOTES, 'UTF-8')
            . '</p>'
            . '<p>' . htmlspecialchars('Ihre Buchung bleibt im Plan, bis Sie sie stornieren.', ENT_QUOTES, 'UTF-8') . '</p>';
        if ($link !== '') {
            $html .= '<p>' . htmlspecialchars('Wenn Sie die Buchung stornieren wollen, bitte folgenden Link aufrufen:', ENT_QUOTES, 'UTF-8')
                . '<br><a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">'
                . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '</a></p>';
        }

        $mail = new \StudipMail();
        $this->applySender($mail);
        $mail->setSubject(sprintf(
            'Hinweis Stundenplan %s, %s, %s %s–%s',
            $place,
            $purpose,
            $begin->format('d.m.Y'),
            $begin->format('H:i'),
            $end->format('H:i')
        ));
        $mail->addRecipient($email);
        $mail->setBodyText(implode("\n", $lines));
        $mail->setBodyHtml($html);

        $copy = '';
        if (class_exists(Config::class)) {
            $copy = trim((string) (Config::get()->MOSES_KIOSK_CANCEL_EMAIL ?? ''));
        }
        if ($copy !== '' && strcasecmp($copy, $email) !== 0 && filter_var($copy, FILTER_VALIDATE_EMAIL)) {
            $mail->addRecipient($copy, '', 'Cc');
        }

        if ($mail->send() !== true) {
            throw new \RuntimeException('Hinweis-Mail nicht gesendet');
        }
    }

    private function applySender(\StudipMail $mail): void
    {
        if (!class_exists(Config::class)) {
            return;
        }

        $from = trim((string) (Config::get()->MOSES_KIOSK_MAIL_FROM ?? ''));
        if ($from !== '' && filter_var($from, FILTER_VALIDATE_EMAIL)) {
            $mail->setSenderEmail($from);
            $mail->setSenderName('Raumplan Medizinische Fakultät');
        }

        $reply = trim((string) (Config::get()->MOSES_KIOSK_CANCEL_EMAIL ?? ''));
        if ($reply !== '' && filter_var($reply, FILTER_VALIDATE_EMAIL)) {
            $mail->setReplyToEmail($reply);
        }
    }

    private function placeLabel(string $building, string $room): string
    {
        $building = trim($building);
        $room = trim($room);
        if ($building !== '') {
            return $building . ' Raum ' . $room;
        }

        return 'Raum ' . $room;
    }

    private function emailFromComment(string $comment): string
    {
        if (!preg_match('/E-Mail:\s*([^\/|]+)/u', $comment, $matches)) {
            return '';
        }

        return trim($matches[1]);
    }

    private function tokenFromComment(string $comment): string
    {
        if (!preg_match('/TOKEN:([a-f0-9]{32})/i', $comment, $matches)) {
            return '';
        }

        return strtolower($matches[1]);
    }
}
