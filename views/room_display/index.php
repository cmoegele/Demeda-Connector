<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title><?= htmlReady($room_name) ?> — <?= _('Raumaushang') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Bricolage+Grotesque:wght@600;700&display=swap">
    <link rel="stylesheet" href="<?= htmlReady($asset_css) ?>">
</head>
<body class="moses-room-display"
      data-room-id="<?= htmlReady($room_id) ?>"
      data-data-url="<?= htmlReady($data_url) ?>"
      data-current-week="<?= htmlReady($current_week) ?>"
      data-refresh="<?= (int) $refresh_seconds ?>"
      data-reset="<?= (int) $reset_seconds ?>"
      data-room-name="<?= htmlReady($room_name) ?>"
      data-building-name="<?= htmlReady($building_name) ?>"
      data-room-title="<?= htmlReady($room_title) ?>"
      data-calendar-week="<?= (int) $calendar_week ?>"
      data-home-url="<?= htmlReady($home_url) ?>"
      data-modal-close-seconds="30">

<? if (!empty($status_message)): ?>
    <div class="mrd-flash<?= !empty($status_is_warning) ? ' mrd-flash-warn' : '' ?>"><?= htmlReady($status_message) ?></div>
<? endif ?>

<header class="mrd-topbar">
    <div class="mrd-clock-wrap">
        <div class="mrd-date" id="mrd-date" aria-live="polite"></div>
        <div class="mrd-analog-clock" id="mrd-analog-clock" aria-hidden="true">
            <div class="mrd-analog-face">
                <span class="mrd-hand mrd-hand-hour"></span>
                <span class="mrd-hand mrd-hand-minute"></span>
            </div>
        </div>
        <div class="mrd-digital-clock" id="mrd-clock"></div>
    </div>

    <div class="mrd-title-block">
        <h1 class="mrd-room-heading" id="mrd-room-title"><?= htmlReady($room_title) ?></h1>
        <? if ($seats): ?>
            <p class="mrd-room-meta" id="mrd-room-meta"><?= htmlReady(sprintf(_('%d Plätze'), $seats)) ?></p>
        <? endif ?>
    </div>

    <div class="mrd-topbar-end">
        <img class="mrd-logo" src="<?= htmlReady($logo_url) ?>" alt="<?= _('Universität Augsburg — Medizinische Fakultät') ?>">
        <? if (!empty($kiosk_booking_enabled)): ?>
            <a class="mrd-temp-book" href="<?= htmlReady($book_url) ?>" title="<?= _('Stundenplanänderungen haben immer Vorrang') ?>">
                <span class="mrd-temp-book-label"><?= _('BUCHEN') ?></span>
                <span class="mrd-temp-book-tip" role="tooltip"><?= _('Stundenplanänderungen haben immer Vorrang') ?></span>
            </a>
        <? endif ?>
        <button type="button" class="mrd-topbar-close" id="mrd-exit" aria-label="<?= _('Schließen') ?>" title="<?= _('Zurück / Schließen') ?>">×</button>
    </div>
</header>

<section class="mrd-calendar" aria-label="<?= _('Wochenbelegung') ?>">
    <button type="button" class="mrd-nav mrd-nav-prev" id="mrd-prev-week" aria-label="<?= _('Vorherige Woche') ?>">‹</button>

    <div class="mrd-grid-wrap">
        <div class="mrd-grid-head" id="mrd-grid-head">
            <div class="mrd-grid-corner">
                <span class="mrd-kw-label" id="mrd-kw-label">KW<?= (int) $calendar_week ?></span>
            </div>
            <? foreach ($grid['columns'] as $column): ?>
                <div class="mrd-grid-dayhead<?= ($column['date'] ?? '') === $kiosk_today ? ' mrd-grid-dayhead-today' : '' ?>"
                     data-date="<?= htmlReady($column['date']) ?>">
                    <span class="mrd-grid-dayname">
                        <span class="mrd-day-full"><?= htmlReady($column['label']) ?></span>
                        <span class="mrd-day-short"><?= htmlReady($column['short'] ?? '') ?></span>
                    </span>
                    <span class="mrd-grid-daydate"><?= htmlReady($column['sublabel']) ?></span>
                </div>
            <? endforeach ?>
        </div>

        <div class="mrd-grid-body"
             id="mrd-grid-body"
             data-hour-start="<?= (int) $grid['hour_start'] ?>"
             data-hour-end="<?= (int) $grid['hour_end'] ?>"
             style="--mrd-slot-count: <?= (int) $grid['slot_count'] ?>;">
            <div class="mrd-time-axis" id="mrd-time-axis">
                <? foreach ($grid['hours'] as $hour): ?>
                    <div class="mrd-hour-label"><?= htmlReady($hour) ?></div>
                <? endforeach ?>
                <? if ($kiosk_today_in_week && $kiosk_now_percent !== null): ?>
                    <span class="mrd-now-dot" style="top: <?= (float) $kiosk_now_percent ?>%"></span>
                <? endif ?>
            </div>

            <div class="mrd-day-columns" id="mrd-day-columns">
                <? foreach ($grid['columns'] as $column): ?>
                    <? $is_today = ($column['date'] ?? '') === $kiosk_today; ?>
                    <div class="mrd-day-column<?= $is_today ? ' mrd-day-column-today' : '' ?>"
                         data-date="<?= htmlReady($column['date']) ?>">
                        <div class="mrd-day-gridlines" aria-hidden="true"></div>
                        <? if ($is_today && $kiosk_now_percent !== null): ?>
                            <span class="mrd-now-line" style="top: <?= (float) $kiosk_now_percent ?>%"></span>
                        <? endif ?>
                        <div class="mrd-day-events">
                            <? foreach ($grid['events'] as $event): ?>
                                <? if ((int) $event['column'] !== (int) $column['index']) continue; ?>
                                <article class="mrd-event mrd-event-<?= htmlReady($event['type']) ?><?= !empty($event['current']) ? ' mrd-event-current' : '' ?> <?= htmlReady($event['module'] ?? \MosesConnector\RoomDisplay\RoomScheduleService::moduleCssClass((string) ($event['title'] ?? ''))) ?>"
                                         role="button"
                                         tabindex="0"
                                         style="--mrd-top: <?= (int) $event['top'] ?>; --mrd-span: <?= (int) $event['span'] ?>; --mrd-hue: <?= (int) ($event['hue'] ?? 270) ?>;"
                                         data-detail="<?= htmlReady(json_encode($event['detail'] ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"
                                         data-ics-url="<?= htmlReady($event['ics_url'] ?? '') ?>">
                                    <span class="mrd-event-title"><?= htmlReady($event['title']) ?></span>
                                    <? if (!empty($event['time'])): ?>
                                        <span class="mrd-event-time"><?= htmlReady($event['time']) ?></span>
                                    <? endif ?>
                                    <? if (!empty($event['subtitle']) && $event['subtitle'] !== ($event['title'] ?? '')): ?>
                                        <span class="mrd-event-subtitle"><?= htmlReady($event['subtitle']) ?></span>
                                    <? endif ?>
                                </article>
                            <? endforeach ?>
                        </div>
                    </div>
                <? endforeach ?>
            </div>
        </div>
    </div>

    <button type="button" class="mrd-nav mrd-nav-next" id="mrd-next-week" aria-label="<?= _('Nächste Woche') ?>">›</button>
</section>

<div class="mrd-modal" id="mrd-modal" hidden>
    <div class="mrd-modal-backdrop" data-close="1"></div>
    <div class="mrd-modal-panel" role="dialog" aria-modal="true" aria-labelledby="mrd-modal-title">
        <button type="button" class="mrd-modal-close" id="mrd-modal-close" aria-label="<?= _('Schließen') ?>">×</button>
        <div class="mrd-modal-content">
            <div class="mrd-modal-main">
                <h2 class="mrd-modal-title" id="mrd-modal-title"></h2>
                <p class="mrd-modal-time" id="mrd-modal-time"></p>
                <p class="mrd-modal-location" id="mrd-modal-location"></p>

                <section class="mrd-modal-section" id="mrd-modal-units-wrap" hidden>
                    <h3><?= _('Lehreinheit') ?></h3>
                    <ul id="mrd-modal-units"></ul>
                </section>

                <section class="mrd-modal-section" id="mrd-modal-modules-wrap" hidden>
                    <h3><?= _('Studienmodule') ?></h3>
                    <ul id="mrd-modal-modules"></ul>
                </section>

                <p class="mrd-modal-countdown" id="mrd-modal-countdown" aria-live="polite"></p>
                <a class="mrd-btn mrd-modal-cancel" id="mrd-modal-cancel" hidden><?= _('Stornieren') ?></a>
            </div>

            <aside class="mrd-modal-side">
                <div class="mrd-qr-block">
                    <h3><?= _('Kalender') ?></h3>
                    <div id="mrd-qr-calendar" class="mrd-qr"></div>
                    <a class="mrd-qr-link" id="mrd-ics-link" href="#" download><?= _('Termin herunterladen (.ics)') ?></a>
                </div>
                <div class="mrd-qr-block mrd-qr-contact" id="mrd-modal-contact-wrap" hidden>
                    <h3><?= _('Kontakt') ?></h3>
                    <p class="mrd-qr-hint"><?= _('Zum Kontakt aufnehmen QR-Code scannen.') ?></p>
                    <div id="mrd-qr-contact" class="mrd-qr"></div>
                </div>
            </aside>
        </div>
    </div>
</div>

<script src="<?= htmlReady($studip_jquery) ?>"></script>
<script src="<?= htmlReady($studip_qrcode) ?>"></script>
<script src="<?= htmlReady($asset_js) ?>" defer></script>
</body>
</html>
