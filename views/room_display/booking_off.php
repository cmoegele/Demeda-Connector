<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= _('Raumbuchung') ?></title>
    <link rel="stylesheet" href="<?= htmlReady($asset_css) ?>">
</head>
<body class="moses-room-display moses-room-booking">
<main class="mrd-booking-form">
    <img class="mrd-logo" src="<?= htmlReady($logo_url) ?>" alt="<?= _('Universität Augsburg — Medizinische Fakultät') ?>">
    <h1><?= _('Raumbuchung ist derzeit nicht möglich') ?></h1>
    <p><?= _('Neue Buchungen sind abgeschaltet. Der Belegungsplan bleibt sichtbar. Ein Storno-Link aus einer bereits verschickten E-Mail funktioniert weiter.') ?></p>
    <? if (!empty($display_url)): ?>
        <p><a class="mrd-btn" href="<?= htmlReady($display_url) ?>"><?= _('Zum Raumplan') ?></a></p>
    <? endif ?>
</main>
</body>
</html>
