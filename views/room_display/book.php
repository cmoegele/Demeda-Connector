<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlReady($room->name) ?> — <?= _('Temporäre Buchung') ?></title>
    <link rel="stylesheet" href="<?= htmlReady($asset_css) ?>">
</head>
<body class="moses-room-display moses-room-booking">
<main class="mrd-booking-form">
    <h1><?= htmlReady($room->name) ?></h1>
    <p>
        <? if ($has_booking_rights): ?>
            <?= sprintf(
                _('Direktbuchung als temporäre Reservierung (max. %u Tage).'),
                $max_booking_days
            ) ?>
        <? else: ?>
            <?= sprintf(
                _('Raumanfrage (max. %u Tage, Freigabe erforderlich).'),
                $max_booking_days
            ) ?>
        <? endif ?>
    </p>

    <form method="post" action="<?= htmlReady($execute_book_url) ?>">
        <?= CSRFProtection::tokenTag() ?>

        <label>
            <?= _('Beginn') ?>
            <input type="datetime-local" name="begin" required>
        </label>

        <label>
            <?= _('Ende') ?>
            <input type="datetime-local" name="end" required>
        </label>

        <label>
            <?= _('Zweck / Kommentar') ?>
            <textarea name="comment" rows="3" placeholder="<?= _('Optional') ?>"></textarea>
        </label>

        <? if ($min_booking_days > 0): ?>
            <p class="mrd-hint">
                <?= sprintf(_('Mindestdauer: %u Tag(e).'), $min_booking_days) ?>
            </p>
        <? endif ?>

        <div class="mrd-booking-actions">
            <button type="submit" class="mrd-btn mrd-btn-primary">
                <?= $has_booking_rights ? _('Buchen') : _('Anfrage senden') ?>
            </button>
            <a class="mrd-btn" href="<?= htmlReady($display_url) ?>"><?= _('Zurück') ?></a>
        </div>
    </form>
</main>
</body>
</html>
