<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlReady($room->name) ?> — <?= _('Stornierung') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Bricolage+Grotesque:wght@600;700&display=swap">
    <link rel="stylesheet" href="<?= htmlReady($asset_css) ?>">
</head>
<body class="moses-room-display moses-room-booking">

<header class="mrd-topbar mrd-booking-topbar">
    <div class="mrd-clock-wrap">
        <div class="mrd-date" id="mrd-date" aria-live="polite"></div>
        <div class="mrd-digital-clock" id="mrd-clock"></div>
    </div>

    <div class="mrd-title-block">
        <div class="mrd-title-inner">
            <img class="mrd-logo" src="<?= htmlReady($logo_url) ?>" alt="<?= _('Universität Augsburg — Medizinische Fakultät') ?>">
            <div class="mrd-temp-book mrd-temp-book-static">
                <span class="mrd-temp-book-label"><?= _('STORNIEREN') ?></span>
            </div>
        </div>
    </div>

    <a class="mrd-topbar-close" href="<?= htmlReady($display_url) ?>" aria-label="<?= _('Zurück') ?>" title="<?= _('Zurück') ?>">×</a>
</header>

<main class="mrd-booking-form">
    <h1 class="mrd-booking-room"><?= htmlReady($room->name) ?></h1>
    <p class="mrd-field-hint">
        <?= _('Hier sagen Sie eine temporäre Buchung von diesem Display ab. Wählen Sie den Termin und geben Sie dieselbe E-Mail an wie beim Buchen. Wir schicken die Stornierung an diese Adresse und nehmen den Termin danach aus dem Plan. Stundenplan-Termine lassen sich hier nicht absagen. Diese Seite bleibt offen, bis Sie selbst zurückgehen.') ?>
    </p>

    <? if (!empty($error_message)): ?>
        <div class="mrd-flash mrd-flash-error" role="alert"><?= htmlReady($error_message) ?></div>
    <? endif ?>

    <? if (empty($bookings)): ?>
        <p><?= _('Für diesen Raum gibt es keine kommende temporäre Buchung.') ?></p>
        <div class="mrd-booking-actions">
            <a class="mrd-btn" href="<?= htmlReady($book_url) ?>"><?= _('Buchen') ?></a>
            <a class="mrd-btn" href="<?= htmlReady($display_url) ?>"><?= _('Zurück') ?></a>
        </div>
    <? else: ?>
        <form method="post" action="<?= htmlReady($execute_cancel_url) ?>" id="mrd-cancel-form">
            <?= CSRFProtection::tokenTag() ?>

            <fieldset class="mrd-booking-fieldset">
                <legend><?= _('Welche Buchung?') ?></legend>
                <div class="mrd-cancel-list">
                    <? foreach ($bookings as $item): ?>
                        <label class="mrd-cancel-choice">
                            <input type="radio" name="event_key" value="<?= htmlReady($item['key']) ?>" required
                                   <?= ($selected_event !== '' && $selected_event === $item['key']) ? 'checked' : '' ?>>
                            <span><?= htmlReady($item['label']) ?></span>
                        </label>
                    <? endforeach ?>
                </div>
            </fieldset>

            <label>
                <?= _('E-Mail der Buchung') ?> <span class="mrd-required">*</span>
                <input type="text" name="contact_email" id="mrd-contact-email"
                       data-vk="email"
                       inputmode="email"
                       required
                       placeholder="<?= _('dieselbe Adresse wie bei der Buchung') ?>">
                <span class="mrd-field-hint"><?= _('Pflicht. Die Stornierung geht an diese Adresse und nur, wenn sie zur Buchung passt.') ?></span>
            </label>

            <label>
                <?= _('Handynummer') ?>
                <input type="text" name="contact_phone" id="mrd-contact-phone"
                       data-vk="phone"
                       inputmode="tel"
                       placeholder="<?= _('freiwillig') ?>">
                <span class="mrd-field-hint"><?= _('Freiwillig. Steht dann mit in der E-Mail.') ?></span>
            </label>

            <div class="mrd-booking-actions">
                <button type="submit" class="mrd-btn mrd-btn-primary"><?= _('Stornierung senden') ?></button>
                <a class="mrd-btn" href="<?= htmlReady($display_url) ?>"><?= _('Zurück') ?></a>
            </div>
        </form>
    <? endif ?>
</main>
<script src="<?= htmlReady($asset_keyboard_js) ?>"></script>
<script>
(function () {
    'use strict';

    const clockEl = document.getElementById('mrd-clock');
    const dateEl = document.getElementById('mrd-date');
    const form = document.getElementById('mrd-cancel-form');

    function pad(n) {
        return String(n).padStart(2, '0');
    }

    function updateClock() {
        const now = new Date();
        if (clockEl) {
            clockEl.textContent = pad(now.getHours()) + ':' + pad(now.getMinutes());
        }
        if (dateEl) {
            dateEl.textContent = pad(now.getDate()) + '.' + pad(now.getMonth() + 1) + '.' + now.getFullYear();
        }
    }

    updateClock();
    setInterval(updateClock, 1000);

    if (!form) {
        return;
    }

    form.addEventListener('submit', function (ev) {
        const chosen = form.querySelector('input[name="event_key"]:checked');
        const email = (document.getElementById('mrd-contact-email').value || '').trim();
        const phone = (document.getElementById('mrd-contact-phone').value || '').trim();
        if (!chosen) {
            ev.preventDefault();
            alert('<?= _('Bitte die Buchung auswählen.') ?>');
            return;
        }
        if (!email || email.indexOf('@') < 1) {
            ev.preventDefault();
            alert('<?= _('Bitte die E-Mail-Adresse der Buchung angeben.') ?>');
            return;
        }
        if (phone && phone.replace(/\D/g, '').length < 6) {
            ev.preventDefault();
            alert('<?= _('Die Handynummer ist freiwillig. Wenn Sie eine angeben, bitte vollständig.') ?>');
        }
    });
})();
</script>
</body>
</html>
