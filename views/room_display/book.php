<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlReady($room->name) ?> — <?= _('Temporäre Buchung') ?></title>
    <link rel="stylesheet" href="<?= htmlReady($asset_css) ?>">
</head>
<body class="moses-room-display moses-room-booking"
      data-min-hours="<?= (int) $min_booking_hours ?>"
      data-max-hours="<?= (int) $max_booking_hours ?>">
<main class="mrd-booking-form">
    <h1><?= htmlReady($room->name) ?></h1>
    <p>
        <? if ($has_booking_rights): ?>
            <?= sprintf(
                _('Direktbuchung als temporäre Reservierung (%u–%u Stunden, gleicher Tag, 5-Minuten-Raster).'),
                (int) $min_booking_hours,
                (int) $max_booking_hours
            ) ?>
        <? else: ?>
            <?= sprintf(
                _('Raumanfrage (%u–%u Stunden, gleicher Tag, Freigabe erforderlich).'),
                (int) $min_booking_hours,
                (int) $max_booking_hours
            ) ?>
        <? endif ?>
    </p>

    <form method="post" action="<?= htmlReady($execute_book_url) ?>" id="mrd-booking-form">
        <?= CSRFProtection::tokenTag() ?>

        <label>
            <?= _('Beginn') ?>
            <input type="datetime-local" name="begin" id="mrd-booking-begin" required step="300">
        </label>

        <label>
            <?= _('Ende') ?>
            <input type="datetime-local" name="end" id="mrd-booking-end" required step="300">
        </label>

        <label>
            <?= _('Zweck / Kommentar') ?>
            <textarea name="comment" rows="3" placeholder="<?= _('Optional') ?>"></textarea>
        </label>

        <p class="mrd-hint" id="mrd-booking-hint"></p>

        <div class="mrd-booking-actions">
            <button type="submit" class="mrd-btn mrd-btn-primary">
                <?= $has_booking_rights ? _('Buchen') : _('Anfrage senden') ?>
            </button>
            <a class="mrd-btn" href="<?= htmlReady($display_url) ?>"><?= _('Zurück') ?></a>
        </div>
    </form>
</main>
<script>
(function () {
    'use strict';

    const root = document.body;
    const minHours = Math.max(1, parseInt(root.dataset.minHours, 10) || 1);
    const maxHours = Math.max(minHours, parseInt(root.dataset.maxHours, 10) || 8);
    const beginEl = document.getElementById('mrd-booking-begin');
    const endEl = document.getElementById('mrd-booking-end');
    const hintEl = document.getElementById('mrd-booking-hint');
    const form = document.getElementById('mrd-booking-form');

    function pad(n) {
        return String(n).padStart(2, '0');
    }

    function snap(date) {
        const d = new Date(date.getTime());
        const total = d.getHours() * 60 + d.getMinutes();
        const snapped = Math.round(total / 5) * 5;
        d.setHours(Math.floor(snapped / 60), snapped % 60, 0, 0);
        return d;
    }

    function toLocalInputValue(date) {
        return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate())
            + 'T' + pad(date.getHours()) + ':' + pad(date.getMinutes());
    }

    function parseInput(el) {
        if (!el || !el.value) {
            return null;
        }
        return snap(new Date(el.value));
    }

    function defaultRange() {
        const start = snap(new Date());
        start.setMinutes(start.getMinutes() + (5 - (start.getMinutes() % 5 || 5)));
        const end = new Date(start.getTime() + minHours * 3600000);
        return { start: snap(start), end: snap(end) };
    }

    function updateHint() {
        const begin = parseInput(beginEl);
        const end = parseInput(endEl);
        if (!begin || !end || !hintEl) {
            return;
        }
        const hours = (end - begin) / 3600000;
        if (begin.toDateString() !== end.toDateString()) {
            hintEl.textContent = '<?= _('Ende muss am selben Tag wie der Beginn liegen.') ?>';
            return;
        }
        if (hours < minHours || hours > maxHours) {
            hintEl.textContent = '<?= _('Dauer') ?> ' + minHours + '–' + maxHours + ' <?= _('Stunden.') ?>';
            return;
        }
        hintEl.textContent = Math.round(hours * 10) / 10 + ' <?= _('Stunden') ?>';
    }

    function onBeginChange() {
        const begin = parseInput(beginEl);
        if (!begin) {
            return;
        }
        beginEl.value = toLocalInputValue(begin);
        const end = parseInput(endEl);
        if (!end || end <= begin || end.toDateString() !== begin.toDateString()) {
            const next = new Date(begin.getTime() + minHours * 3600000);
            endEl.value = toLocalInputValue(snap(next));
        }
        updateHint();
    }

    function onEndChange() {
        const begin = parseInput(beginEl);
        let end = parseInput(endEl);
        if (!begin || !end) {
            return;
        }
        if (end.toDateString() !== begin.toDateString()) {
            end = new Date(begin);
            end.setHours(23, 55, 0, 0);
        }
        endEl.value = toLocalInputValue(end);
        updateHint();
    }

    const defaults = defaultRange();
    beginEl.value = toLocalInputValue(defaults.start);
    endEl.value = toLocalInputValue(defaults.end);
    updateHint();

    beginEl.addEventListener('change', onBeginChange);
    endEl.addEventListener('change', onEndChange);

    form.addEventListener('submit', function (ev) {
        onBeginChange();
        onEndChange();
        const begin = parseInput(beginEl);
        const end = parseInput(endEl);
        if (!begin || !end) {
            return;
        }
        const hours = (end - begin) / 3600000;
        if (begin.toDateString() !== end.toDateString()) {
            ev.preventDefault();
            alert('<?= _('Buchungen nur am selben Tag möglich.') ?>');
            return;
        }
        if (hours < minHours || hours > maxHours) {
            ev.preventDefault();
            alert('<?= _('Bitte eine Dauer zwischen') ?> ' + minHours + ' <?= _('und') ?> ' + maxHours + ' <?= _('Stunden wählen.') ?>');
        }
    });
})();
</script>
</body>
</html>
