<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= _('Buchung stornieren') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Bricolage+Grotesque:wght@600;700&display=swap">
    <link rel="stylesheet" href="<?= htmlReady($asset_css) ?>">
</head>
<body class="moses-room-display moses-room-booking">

<header class="mrd-topbar mrd-booking-topbar">
    <div class="mrd-title-block">
        <div class="mrd-title-inner">
            <img class="mrd-logo" src="<?= htmlReady($logo_url) ?>" alt="<?= _('Universität Augsburg — Medizinische Fakultät') ?>">
            <div class="mrd-temp-book mrd-temp-book-static">
                <span class="mrd-temp-book-label"><?= _('STORNIEREN') ?></span>
            </div>
        </div>
    </div>
    <? if ($display_url !== ''): ?>
        <a class="mrd-topbar-close" href="<?= htmlReady($display_url) ?>" aria-label="<?= _('Zurück') ?>" title="<?= _('Zurück') ?>">×</a>
    <? endif ?>
</header>

<main class="mrd-booking-form">
    <h1 class="mrd-booking-room"><?= $room ? htmlReady($room->name) : _('Buchung') ?></h1>
    <p class="mrd-field-hint">
        <?= _('Dieser Link stammt aus der Buchungsbestätigung. Die Stornierung wird erst ausgeführt, wenn Sie sie hier bestätigen. Danach geht eine Mail an die Kontaktadresse und der Termin verschwindet aus dem Türdisplay.') ?>
    </p>

    <? if (!empty($error_message)): ?>
        <div class="mrd-flash mrd-flash-error" role="alert"><?= htmlReady($error_message) ?></div>
    <? endif ?>

    <? if ($booking_label === '' || $token === ''): ?>
        <p><?= _('Dieser Stornierungslink ist nicht mehr gültig.') ?></p>
    <? else: ?>
        <p class="mrd-cancel-choice"><?= htmlReady($booking_label) ?></p>
        <form method="post" action="<?= htmlReady($execute_url) ?>">
            <?= CSRFProtection::tokenTag() ?>
            <input type="hidden" name="token" value="<?= htmlReady($token) ?>">
            <div class="mrd-booking-actions">
                <button type="submit" class="mrd-btn mrd-btn-primary"><?= _('Buchung stornieren') ?></button>
                <? if ($display_url !== ''): ?>
                    <a class="mrd-btn" href="<?= htmlReady($display_url) ?>"><?= _('Zurück') ?></a>
                <? endif ?>
            </div>
        </form>
    <? endif ?>
</main>
</body>
</html>
