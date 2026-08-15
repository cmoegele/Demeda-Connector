<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlReady($room->name) ?> — <?= _('Temporäre Buchung') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Bricolage+Grotesque:wght@600;700&display=swap">
    <link rel="stylesheet" href="<?= htmlReady($asset_css) ?>">
</head>
<body class="moses-room-display moses-room-booking"
      data-min-minutes="<?= (int) $min_booking_minutes ?>"
      data-max-minutes="<?= (int) $max_booking_minutes ?>"
      data-display-url="<?= htmlReady($display_url) ?>"
      data-idle-seconds="20">

<header class="mrd-topbar mrd-booking-topbar">
    <div class="mrd-clock-wrap">
        <div class="mrd-date" id="mrd-date" aria-live="polite"></div>
        <div class="mrd-digital-clock" id="mrd-clock"></div>
    </div>

    <div class="mrd-title-block">
        <div class="mrd-title-inner">
            <img class="mrd-logo" src="<?= htmlReady($logo_url) ?>" alt="<?= _('Universität Augsburg — Medizinische Fakultät') ?>">
            <div class="mrd-temp-book mrd-temp-book-static">
                <span class="mrd-temp-book-label"><?= _('Temporär buchen') ?></span>
                <span class="mrd-temp-book-hint"><?= _('Hinweis für ungestörtes Lernen hier Temporär buchen!') ?></span>
            </div>
        </div>
    </div>

    <a class="mrd-topbar-close" href="<?= htmlReady($display_url) ?>" aria-label="<?= _('Zurück') ?>" title="<?= _('Zurück') ?>">×</a>
</header>

<main class="mrd-booking-form">
    <h1 class="mrd-booking-room"><?= htmlReady($room->name) ?></h1>

    <p class="mrd-idle-hint" id="mrd-idle-hint" aria-live="polite"></p>

    <? if (!empty($error_message)): ?>
        <div class="mrd-flash mrd-flash-error" role="alert"><?= htmlReady($error_message) ?></div>
    <? endif ?>

    <form method="post" action="<?= htmlReady($execute_book_url) ?>" id="mrd-booking-form">
        <?= CSRFProtection::tokenTag() ?>

        <fieldset class="mrd-booking-fieldset">
            <legend><?= _('Beginn') ?></legend>
            <label class="mrd-booking-date">
                <?= _('Datum') ?>
                <input type="date" name="begin_date" id="mrd-begin-date" required>
            </label>
            <div class="mrd-time-row">
                <label>
                    <?= _('Uhrzeit') ?>
                    <select name="begin_hour" id="mrd-begin-hour" required></select>
                </label>
                <span class="mrd-time-sep">:</span>
                <label>
                    <span class="mrd-sr-only"><?= _('Minuten') ?></span>
                    <select name="begin_minute" id="mrd-begin-minute" required></select>
                </label>
            </div>
        </fieldset>

        <fieldset class="mrd-booking-fieldset">
            <legend><?= _('Ende') ?></legend>
            <label class="mrd-booking-date">
                <?= _('Datum') ?>
                <input type="date" name="end_date" id="mrd-end-date" required>
            </label>
            <div class="mrd-time-row">
                <label>
                    <?= _('Uhrzeit') ?>
                    <select name="end_hour" id="mrd-end-hour" required></select>
                </label>
                <span class="mrd-time-sep">:</span>
                <label>
                    <span class="mrd-sr-only"><?= _('Minuten') ?></span>
                    <select name="end_minute" id="mrd-end-minute" required></select>
                </label>
            </div>
        </fieldset>

        <label>
            <?= _('Zweck / Kommentar') ?> <span class="mrd-required">*</span>
            <textarea name="comment" id="mrd-comment" rows="3" required minlength="3"
                      data-vk="text"
                      placeholder="<?= _('z. B. Repetitorium Anatomie, Übungsgruppe 3, Prüfungsvorbereitung …') ?>"></textarea>
            <span class="mrd-field-hint"><?= _('Pflichtfeld — kurz beschreiben, wofür der Raum genutzt wird.') ?></span>
        </label>

        <label>
            <?= _('Kontakt-E-Mail') ?>
            <input type="text" name="contact_email" id="mrd-contact-email"
                   data-vk="email"
                   inputmode="email"
                   placeholder="<?= _('name@uni-augsburg.de') ?>">
        </label>

        <label>
            <?= _('Handynummer') ?>
            <input type="text" name="contact_phone" id="mrd-contact-phone"
                   data-vk="phone"
                   inputmode="tel"
                   placeholder="<?= _('z. B. 0171 1234567') ?>">
        </label>
        <p class="mrd-field-hint mrd-contact-hint">
            <span class="mrd-required">*</span>
            <?= _('Mindestens E-Mail oder Handynummer angeben (für Rückfragen).') ?>
        </p>

        <p class="mrd-hint" id="mrd-booking-hint"></p>

        <div class="mrd-booking-actions">
            <button type="submit" class="mrd-btn mrd-btn-primary">
                <?= _('Buchen') ?>
            </button>
            <a class="mrd-btn" href="<?= htmlReady($display_url) ?>"><?= _('Zurück') ?></a>
        </div>
    </form>
</main>
<script src="<?= htmlReady($asset_keyboard_js) ?>"></script>
<script>
(function () {
    'use strict';

    const root = document.body;
    const minMinutes = Math.max(15, parseInt(root.dataset.minMinutes, 10) || 15);
    const maxMinutes = Math.max(minMinutes, parseInt(root.dataset.maxMinutes, 10) || 480);
    const displayUrl = root.dataset.displayUrl || '';
    const idleSeconds = Math.max(5, parseInt(root.dataset.idleSeconds, 10) || 20);
    const beginDate = document.getElementById('mrd-begin-date');
    const endDate = document.getElementById('mrd-end-date');
    const beginHour = document.getElementById('mrd-begin-hour');
    const beginMinute = document.getElementById('mrd-begin-minute');
    const endHour = document.getElementById('mrd-end-hour');
    const endMinute = document.getElementById('mrd-end-minute');
    const hintEl = document.getElementById('mrd-booking-hint');
    const idleHint = document.getElementById('mrd-idle-hint');
    const form = document.getElementById('mrd-booking-form');
    const contactEmail = document.getElementById('mrd-contact-email');
    const contactPhone = document.getElementById('mrd-contact-phone');
    const commentField = document.getElementById('mrd-comment');
    const clockEl = document.getElementById('mrd-clock');
    const dateEl = document.getElementById('mrd-date');

    let idleRemaining = idleSeconds;
    let idleTimer = null;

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

    function fillHours(select) {
        for (let h = 7; h <= 21; h++) {
            const opt = document.createElement('option');
            opt.value = pad(h);
            opt.textContent = pad(h);
            select.appendChild(opt);
        }
    }

    function fillMinutes(select) {
        for (let m = 0; m < 60; m += 5) {
            const opt = document.createElement('option');
            opt.value = pad(m);
            opt.textContent = pad(m);
            select.appendChild(opt);
        }
    }

    function snapMinute(m) {
        return Math.min(55, Math.round(m / 5) * 5);
    }

    function setDateValue(input, date) {
        input.value = date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());
    }

    function setTimeValues(hourSelect, minuteSelect, date) {
        hourSelect.value = pad(date.getHours());
        minuteSelect.value = pad(snapMinute(date.getMinutes()));
    }

    function readDateTime(dateInput, hourSelect, minuteSelect) {
        if (!dateInput.value) {
            return null;
        }
        return new Date(
            dateInput.value + 'T' + hourSelect.value + ':' + minuteSelect.value + ':00'
        );
    }

    function formatDuration(minutes) {
        if (minutes < 60) {
            return minutes + ' <?= _('Minuten') ?>';
        }
        if (minutes % 60 === 0) {
            return (minutes / 60) + ' <?= _('Stunden') ?>';
        }
        const hours = Math.floor(minutes / 60);
        const rest = minutes % 60;
        return hours + ' <?= _('Std.') ?> ' + rest + ' <?= _('Min.') ?>';
    }

    function durationMinutes(begin, end) {
        return Math.round((end - begin) / 60000);
    }

    function updateHint() {
        const begin = readDateTime(beginDate, beginHour, beginMinute);
        const end = readDateTime(endDate, endHour, endMinute);
        if (!begin || !end || !hintEl) {
            return;
        }
        const minutes = durationMinutes(begin, end);
        if (beginDate.value !== endDate.value) {
            hintEl.textContent = '<?= _('Ende muss am selben Tag wie der Beginn liegen.') ?>';
            return;
        }
        if (minutes < minMinutes || minutes > maxMinutes) {
            hintEl.textContent = '<?= _('Dauer') ?>: ' + formatDuration(minMinutes)
                + ' – ' + formatDuration(maxMinutes);
            return;
        }
        hintEl.textContent = formatDuration(minutes);
    }

    function onBeginChange() {
        endDate.value = beginDate.value;
        const begin = readDateTime(beginDate, beginHour, beginMinute);
        if (!begin) {
            return;
        }
        let end = readDateTime(endDate, endHour, endMinute);
        if (!end || end <= begin) {
            end = new Date(begin.getTime() + minMinutes * 60000);
            setTimeValues(endHour, endMinute, end);
        }
        updateHint();
    }

    function resetIdleTimer() {
        idleRemaining = idleSeconds;
        updateIdleHint();
        if (idleTimer) {
            clearInterval(idleTimer);
        }
        idleTimer = setInterval(function () {
            idleRemaining -= 1;
            updateIdleHint();
            if (idleRemaining <= 0) {
                clearInterval(idleTimer);
                if (displayUrl) {
                    window.location.href = displayUrl;
                }
            }
        }, 1000);
    }

    function updateIdleHint() {
        if (!idleHint) {
            return;
        }
        idleHint.textContent = '<?= _('Zurück zur Übersicht in') ?> ' + idleRemaining + ' <?= _('Sekunden (bei Eingabe wird der Timer zurückgesetzt).') ?>';
    }

    [beginDate, beginHour, beginMinute, endDate, endHour, endMinute].forEach(function (el) {
        el.addEventListener('change', function () {
            if (el === beginDate) {
                endDate.value = beginDate.value;
            }
            updateHint();
            resetIdleTimer();
        });
    });
    beginHour.addEventListener('change', onBeginChange);
    beginMinute.addEventListener('change', onBeginChange);

    fillHours(beginHour);
    fillHours(endHour);
    fillMinutes(beginMinute);
    fillMinutes(endMinute);

    const start = new Date();
    start.setMinutes(start.getMinutes() + (5 - (start.getMinutes() % 5 || 5)));
    const endDefault = new Date(start.getTime() + minMinutes * 60000);
    setDateValue(beginDate, start);
    setDateValue(endDate, start);
    setTimeValues(beginHour, beginMinute, start);
    setTimeValues(endHour, endMinute, endDefault);
    updateHint();
    updateClock();
    setInterval(updateClock, 1000);

    ['click', 'touchstart', 'keydown', 'input', 'change'].forEach(function (eventName) {
        document.addEventListener(eventName, resetIdleTimer, { passive: true });
    });
    resetIdleTimer();

    form.addEventListener('submit', function (ev) {
        onBeginChange();
        const begin = readDateTime(beginDate, beginHour, beginMinute);
        const end = readDateTime(endDate, endHour, endMinute);
        const email = (contactEmail.value || '').trim();
        const phone = (contactPhone.value || '').trim();
        const comment = (commentField.value || '').trim();

        if (!begin || !end) {
            ev.preventDefault();
            return;
        }
        if (comment.length < 3) {
            ev.preventDefault();
            alert('<?= _('Bitte einen Zweck/Kommentar mit mindestens 3 Zeichen angeben.') ?>');
            return;
        }
        if (!email && !phone) {
            ev.preventDefault();
            alert('<?= _('Bitte E-Mail oder Handynummer angeben.') ?>');
            return;
        }
        const minutes = durationMinutes(begin, end);
        if (beginDate.value !== endDate.value) {
            ev.preventDefault();
            alert('<?= _('Buchungen nur am selben Tag möglich.') ?>');
            return;
        }
        if (minutes < minMinutes || minutes > maxMinutes) {
            ev.preventDefault();
            alert('<?= _('Bitte eine Dauer zwischen') ?> '
                + formatDuration(minMinutes) + ' <?= _('und') ?> ' + formatDuration(maxMinutes)
                + ' <?= _('wählen.') ?>');
        }
    });
})();
</script>
</body>
</html>
