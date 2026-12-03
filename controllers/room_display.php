<?php

use MosesConnector\RoomDisplay\IcsExporter;
use MosesConnector\RoomDisplay\KioskBookingPolicy;
use MosesConnector\RoomDisplay\PublicPlanSetup;
use MosesConnector\RoomDisplay\RoomScheduleService;
use MosesConnector\RoomDisplay\TemporaryBookingService;

/**
 * @property MosesConnector $plugin
 */
class RoomDisplayController extends PluginController
{
    protected $allow_nobody = true;
    protected $with_session = true;

    public function before_filter(&$action, &$args)
    {
        parent::before_filter($action, $args);

        if (!Config::get()->RESOURCES_ENABLE) {
            throw new AccessDeniedException(
                _('Die Raumverwaltung ist nicht aktiviert.')
            );
        }

        $kiosk_actions = ['index', 'data', 'belegung', 'ics', 'book', 'execute_book', 'cancel', 'execute_cancel', 'cancel_link', 'execute_cancel_link'];
        if (in_array($action, $kiosk_actions, true)) {
            $this->set_layout(null);
        }
    }

    private function kioskAssetUrl(string $file): string
    {
        $version = (string) $this->plugin->getPluginVersion();
        $path = rtrim($this->plugin->getPluginPath(), '/') . '/' . $file;
        if (is_readable($path)) {
            $version .= '.' . filemtime($path);
        }

        return $this->plugin->getPluginURL() . '/' . $file
            . '?v=' . urlencode($version);
    }

    private function showBookingClosed(string $room_id = ''): void
    {
        $this->set_layout(null);
        $this->asset_css = $this->kioskAssetUrl('assets/room_display.css');
        $this->logo_url = $this->kioskLogoUrl();
        $this->display_url = $room_id !== ''
            ? PluginEngine::getURL($this->plugin, [], 'room_display/index/' . $room_id)
            : '';
        $this->render_template('room_display/booking_off');
    }

    private function kioskLogoUrl(): string
    {
        $candidates = [
            'assets/uni-augsburg-logo-med-white.png',
            'assets/uni-augsburg-logo-med-white.jpg',
            'assets/uni-augsburg-logo-med.png',
            'assets/uni-augsburg-logo-med.jpg',
        ];
        $base = rtrim($this->plugin->getPluginPath(), '/');
        foreach ($candidates as $file) {
            if (is_readable($base . '/' . $file)) {
                return $this->kioskAssetUrl($file);
            }
        }

        return $this->kioskAssetUrl('assets/uni-augsburg-logo-med.jpg');
    }

    public function index_action(string $room_id = ''): void
    {
        $room = RoomScheduleService::findPublicRoom($room_id);
        if (!$room) {
            throw new AccessDeniedException(
                _('Dieser Raum ist nicht für die öffentliche Anzeige freigegeben.')
            );
        }

        $week = \Request::get('week');
        $week_date = $week
            ? DateTime::createFromFormat('Y-m-d', $week) ?: new DateTime()
            : new DateTime();

        $service = new RoomScheduleService($room);
        $payload = $service->buildWeekPayload($week_date);

        $user = User::findCurrent();
        $kiosk_booking = KioskBookingPolicy::isEnabled();
        $this->room_id = $room->id;
        $this->room_name = $room->name;
        $this->building_name = $room->building ? $room->building->name : '';
        $this->room_title = $this->building_name !== ''
            ? $this->building_name . ' ' . $room->name
            : sprintf(_('Raum %s'), $room->name);
        $this->seats = (int) ($room->seats ?? 0);
        $this->schedule = $payload;
        $this->data_url = PluginEngine::getURL(
            $this->plugin,
            [],
            'room_display/data/' . $room->id
        );
        $this->book_url = PluginEngine::getURL(
            $this->plugin,
            [],
            'room_display/book/' . $room->id
        );
        $this->login_url = URLHelper::getURL('dispatch.php/login', [
            'again' => 'yes',
            'redirect_url' => PluginEngine::getURL(
                $this->plugin,
                [],
                'room_display/index/' . $room->id
            ),
        ]);
        $this->refresh_seconds = max(
            15,
            (int) (Config::get()->MOSES_ROOM_DISPLAY_REFRESH_SECONDS ?: 60)
        );
        $this->reset_seconds = max(
            30,
            (int) (Config::get()->MOSES_ROOM_DISPLAY_RESET_SECONDS ?: 120)
        );
        $this->max_booking_hours = max(
            1,
            (int) (Config::get()->MOSES_TEMP_BOOKING_MAX_HOURS ?: 8)
        );
        $this->min_booking_minutes = TemporaryBookingService::minDurationMinutes();
        $this->max_booking_minutes = TemporaryBookingService::maxDurationMinutes();
        $this->booking_duration_label = TemporaryBookingService::durationRangeLabel();
        $this->can_book = $kiosk_booking;
        $this->kiosk_booking_enabled = $kiosk_booking;
        $this->is_logged_in = $user instanceof User;
        $this->current_week = RoomScheduleService::mondayOfWeek(new DateTime())->format('Y-m-d');
        $status = (string) \Request::get('status');
        $this->status_message = $this->resolveStatusMessage($status);
        $this->status_is_warning = $status === 'booking_nomail';
        $this->asset_css = $this->kioskAssetUrl('assets/room_display.css');
        $this->asset_js  = $this->kioskAssetUrl('assets/room_display.js');
        $this->calendar_week = (int) $payload['calendar_week'];
        $this->calendar_year = (int) $payload['calendar_year'];
        $this->display_hint = (string) ($payload['hint'] ?? '');
        $this->grid = $payload['grid'];
        $this->kiosk_today = (new DateTime())->format('Y-m-d');
        $now = new DateTime();
        $hour_start = (int) ($payload['grid']['hour_start'] ?? 8);
        $hour_end = (int) ($payload['grid']['hour_end'] ?? 21);
        $now_minutes = (int) $now->format('G') * 60 + (int) $now->format('i');
        $start_minutes = $hour_start * 60;
        $end_minutes = $hour_end * 60;
        $this->kiosk_now_percent = null;
        if ($now_minutes >= $start_minutes && $now_minutes <= $end_minutes) {
            $this->kiosk_now_percent = (($now_minutes - $start_minutes) / ($end_minutes - $start_minutes)) * 100;
        }
        $this->kiosk_today_in_week = false;
        foreach ($payload['grid']['columns'] ?? [] as $column) {
            if (($column['date'] ?? '') === $this->kiosk_today) {
                $this->kiosk_today_in_week = true;
                break;
            }
        }
        $this->logo_url = $this->kioskLogoUrl();
        $this->home_url = URLHelper::getURL('dispatch.php/home');
        $this->studip_jquery = URLHelper::getURL('assets/javascripts/jquery.min.js');
        $this->studip_qrcode  = URLHelper::getURL('assets/javascripts/jquery.qrcode.min.js');
    }

    private function resolveStatusMessage(string $status): string
    {
        return match ($status) {
            'booking' => _('Die Buchung wurde angelegt. Die Bestätigung geht an die angegebene E-Mail.'),
            'booking_nomail' => _('Die Buchung wurde gespeichert. Die Bestätigungsmail konnte nicht verschickt werden.'),
            'cancelled' => _('Die Buchung wurde storniert. Die E-Mail ist raus.'),
            'request' => _('Die Raumanfrage wurde eingereicht.'),
            default   => '',
        };
    }

    public function data_action(string $room_id = ''): void
    {
        $room = RoomScheduleService::findPublicRoom($room_id);
        if (!$room) {
            $this->set_status(404);
            $this->render_json(['error' => 'not_found']);

            return;
        }

        $week = \Request::get('week');
        $week_date = $week
            ? DateTime::createFromFormat('Y-m-d', $week) ?: new DateTime()
            : new DateTime();

        $service = new RoomScheduleService($room);
        $this->render_json($service->buildWeekPayload($week_date));
    }

    /**
     * Belegte Zeiten mehrerer öffentlicher Räume (nur Datum und Uhrzeit).
     * Ersetzt für die Lernorte-Tour den Excel-Export des Stundenplans.
     * rooms = Komma-getrennte Raum-IDs; ohne Angabe alle öffentlichen Räume.
     * from/to = JJJJ-MM-TT, höchstens 186 Tage.
     */
    public function belegung_action(): void
    {
        $from = DateTime::createFromFormat('!Y-m-d', (string) \Request::get('from')) ?: new DateTime('today');
        $to   = DateTime::createFromFormat('!Y-m-d', (string) \Request::get('to')) ?: (clone $from)->modify('+120 days');
        $from->setTime(0, 0, 0);
        $to->setTime(0, 0, 0);
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }
        if ($from->diff($to)->days > 186) {
            $to = (clone $from)->modify('+186 days');
        }

        $rooms = [];
        $raw = trim((string) \Request::get('rooms'));
        if ($raw !== '') {
            foreach (explode(',', $raw) as $id) {
                $room = RoomScheduleService::findPublicRoom(trim($id));
                if ($room) {
                    $rooms[] = $room;
                }
            }
        } else {
            foreach (Room::findAll() ?: [] as $room) {
                if ($room->booking_plan_is_public) {
                    $rooms[] = $room;
                }
            }
        }

        $this->render_json([
            'ok'    => true,
            'from'  => $from->format('Y-m-d'),
            'to'    => $to->format('Y-m-d'),
            'rooms' => RoomScheduleService::occupancyForRooms($rooms, $from, $to),
        ]);
    }

    public function ics_action(string $room_id = '', string $event_key = ''): void
    {
        $room = RoomScheduleService::findPublicRoom($room_id);
        if (!$room || $event_key === '') {
            throw new AccessDeniedException();
        }

        $resolved = RoomScheduleService::resolveEvent($room, $event_key);
        if (!$resolved) {
            throw new AccessDeniedException();
        }

        $ics = IcsExporter::build(
            $room,
            $resolved['booking'],
            $resolved['begin'],
            $resolved['end'],
            $resolved['title']
        );

        $filename = 'raum-' . preg_replace('/[^a-z0-9._-]+/i', '-', $room->name) . '.ics';

        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store');

        echo $ics;
        exit;
    }

    public function book_action(string $room_id = ''): void
    {
        if (!KioskBookingPolicy::isEnabled()) {
            $this->showBookingClosed($room_id);

            return;
        }

        $room = RoomScheduleService::findPublicRoom($room_id);
        if (!$room) {
            throw new AccessDeniedException();
        }

        $this->set_layout(null);
        $this->asset_css = $this->kioskAssetUrl('assets/room_display.css');
        $this->asset_keyboard_js = $this->kioskAssetUrl('assets/room_display_keyboard.js');
        $this->logo_url = $this->kioskLogoUrl();

        $this->room = $room;
        $this->room_id = $room->id;
        $this->max_booking_hours = max(1, (int) (Config::get()->MOSES_TEMP_BOOKING_MAX_HOURS ?: 8));
        $this->min_booking_minutes = TemporaryBookingService::minDurationMinutes();
        $this->max_booking_minutes = TemporaryBookingService::maxDurationMinutes();
        $this->booking_duration_label = TemporaryBookingService::durationRangeLabel();
        $this->execute_book_url = PluginEngine::getURL(
            $this->plugin,
            [],
            'room_display/execute_book/' . $room->id
        );
        $this->display_url = PluginEngine::getURL(
            $this->plugin,
            [],
            'room_display/index/' . $room->id
        );
        $this->cancel_url = PluginEngine::getURL(
            $this->plugin,
            [],
            'room_display/cancel/' . $room->id
        );
        $this->error_message = trim((string) \Request::get('error'));
    }

    public function cancel_action(string $room_id = ''): void
    {
        if (!KioskBookingPolicy::isEnabled()) {
            $this->showBookingClosed($room_id);

            return;
        }

        $room = RoomScheduleService::findPublicRoom($room_id);
        if (!$room) {
            throw new AccessDeniedException();
        }

        $this->set_layout(null);
        $this->asset_css = $this->kioskAssetUrl('assets/room_display.css');
        $this->asset_keyboard_js = $this->kioskAssetUrl('assets/room_display_keyboard.js');
        $this->logo_url = $this->kioskLogoUrl();
        $this->room = $room;
        $this->bookings = (new TemporaryBookingService($room))->upcomingKioskBookings();
        $this->selected_event = trim((string) \Request::get('event'));
        $this->execute_cancel_url = PluginEngine::getURL(
            $this->plugin,
            [],
            'room_display/execute_cancel/' . $room->id
        );
        $this->display_url = PluginEngine::getURL(
            $this->plugin,
            [],
            'room_display/index/' . $room->id
        );
        $this->book_url = PluginEngine::getURL(
            $this->plugin,
            [],
            'room_display/book/' . $room->id
        );
        $this->error_message = trim((string) \Request::get('error'));
    }

    public function execute_cancel_action(string $room_id = ''): void
    {
        if (!\Request::isPost()) {
            throw new MethodNotAllowedException();
        }

        if (!KioskBookingPolicy::isEnabled()) {
            $this->showBookingClosed($room_id);

            return;
        }

        $room = RoomScheduleService::findPublicRoom($room_id);
        if (!$room) {
            throw new AccessDeniedException();
        }

        $eventKey = trim((string) \Request::get('event_key'));
        $contactEmail = trim((string) \Request::get('contact_email'));
        $contactPhone = trim((string) \Request::get('contact_phone'));

        try {
            (new TemporaryBookingService($room))->cancel($eventKey, $contactEmail, $contactPhone);
            $this->redirect(
                PluginEngine::getURL($this->plugin, [], 'room_display/index/' . $room_id)
                . '?status=cancelled'
            );
        } catch (Throwable $e) {
            $this->redirect(
                PluginEngine::getURL($this->plugin, [], 'room_display/cancel/' . $room_id)
                . '?event=' . urlencode($eventKey)
                . '&error=' . urlencode($e->getMessage())
            );
        }
    }

    public function cancel_link_action(string $token = ''): void
    {
        $this->prepareCancelLink($token);
    }

    public function execute_cancel_link_action(string $token = ''): void
    {
        if (!\Request::isPost()) {
            throw new MethodNotAllowedException();
        }

        $posted = trim((string) \Request::get('token'));
        if (preg_match('/^[a-f0-9]{32}$/', $posted)) {
            $token = $posted;
        }

        $booking = TemporaryBookingService::findByCancelToken($token);
        $room = $booking ? RoomScheduleService::findPublicRoom((string) $booking->resource_id) : null;
        if (!$booking || !$room) {
            $this->redirect(
                PluginEngine::getURL($this->plugin, [], 'room_display/cancel_link/' . rawurlencode($token))
                . '?error=' . urlencode(_('Dieser Stornierungslink ist nicht mehr gültig.'))
            );

            return;
        }

        try {
            (new TemporaryBookingService($room))->cancelByToken($token);
            $this->redirect(
                PluginEngine::getURL($this->plugin, [], 'room_display/index/' . $room->id)
                . '?status=cancelled'
            );
        } catch (Throwable $e) {
            $this->redirect(
                PluginEngine::getURL($this->plugin, [], 'room_display/cancel_link/' . rawurlencode($token))
                . '?error=' . urlencode($e->getMessage())
            );
        }
    }

    private function prepareCancelLink(string $token): void
    {
        $this->set_layout(null);
        $this->asset_css = $this->kioskAssetUrl('assets/room_display.css');
        $this->logo_url = $this->kioskLogoUrl();
        $this->token = preg_match('/^[a-f0-9]{32}$/', $token) ? $token : '';
        $booking = $this->token !== '' ? TemporaryBookingService::findByCancelToken($this->token) : null;
        $room = $booking ? RoomScheduleService::findPublicRoom((string) $booking->resource_id) : null;
        $this->room = $room;
        $this->booking_label = '';
        $this->display_url = '';
        if ($booking && $room) {
            $begin = (new \DateTime())->setTimestamp((int) $booking->begin);
            $end = (new \DateTime())->setTimestamp((int) $booking->end);
            $title = trim((string) $booking->description) ?: _('Temporäre Buchung');
            $this->booking_label = sprintf(
                '%s, %s–%s — %s',
                $begin->format('d.m.Y'),
                $begin->format('H:i'),
                $end->format('H:i'),
                $title
            );
            $this->display_url = PluginEngine::getURL(
                $this->plugin,
                [],
                'room_display/index/' . $room->id
            );
        }
        $this->execute_url = PluginEngine::getURL(
            $this->plugin,
            [],
            'room_display/execute_cancel_link/' . rawurlencode($this->token)
        );
        $this->error_message = trim((string) \Request::get('error'));
    }

    private function parseBookingDateTime(string $prefix): ?DateTime
    {
        $date = trim((string) \Request::get($prefix . '_date'));
        $hour = trim((string) \Request::get($prefix . '_hour'));
        $minute = trim((string) \Request::get($prefix . '_minute'));

        if ($date !== '' && $hour !== '' && $minute !== '') {
            $parsed = DateTime::createFromFormat(
                'Y-m-d H:i',
                $date . ' ' . $hour . ':' . $minute
            );

            return $parsed ?: null;
        }

        $combined = trim((string) \Request::get($prefix));
        if ($combined !== '') {
            $parsed = DateTime::createFromFormat('Y-m-d\TH:i', $combined);
            if ($parsed instanceof DateTime) {
                return $parsed;
            }
        }

        return null;
    }

    public function execute_book_action(string $room_id = ''): void
    {
        if (!\Request::isPost()) {
            throw new MethodNotAllowedException();
        }

        if (!KioskBookingPolicy::isEnabled()) {
            $this->showBookingClosed($room_id);

            return;
        }

        $room = RoomScheduleService::findPublicRoom($room_id);
        if (!$room) {
            throw new AccessDeniedException();
        }

        $begin = $this->parseBookingDateTime('begin');
        $end   = $this->parseBookingDateTime('end');
        $comment = trim((string) \Request::get('comment'));
        $contactEmail = trim((string) \Request::get('contact_email'));
        $contactPhone = trim((string) \Request::get('contact_phone'));
        $party = trim((string) \Request::get('party'));
        $openForOthers = \Request::get('open_for_others') === '1';
        $undisturbed = \Request::get('undisturbed') === '1';

        if (!$begin || !$end) {
            $this->redirect(
                PluginEngine::getURL($this->plugin, [], 'room_display/book/' . $room_id)
                . '?error=' . urlencode(_('Bitte Beginn und Ende angeben.'))
            );

            return;
        }

        $begin = TemporaryBookingService::roundToFiveMinutes($begin);
        $end   = TemporaryBookingService::roundToFiveMinutes($end);

        try {
            $result = (new TemporaryBookingService($room))->create(
                $begin,
                $end,
                $comment,
                $contactEmail,
                $contactPhone,
                $party,
                $openForOthers,
                $undisturbed
            );
            $week = RoomScheduleService::mondayOfWeek($begin)->format('Y-m-d');
            $this->redirect(
                PluginEngine::getURL($this->plugin, [], 'room_display/index/' . $room_id)
                . '?status=' . urlencode($result['mode'])
                . '&week=' . urlencode($week)
            );

            return;
        } catch (Throwable $e) {
            $this->redirect(
                PluginEngine::getURL($this->plugin, [], 'room_display/book/' . $room_id)
                . '?error=' . urlencode($e->getMessage())
            );

            return;
        }
    }
}
