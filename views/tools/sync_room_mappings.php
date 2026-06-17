<?php
/**
 * @var ToolsController $controller
 * @var string $api_url
 * @var bool $has_api
 */
?>
<form action="<?= $controller->execute_sync_room_mappings() ?>" method="post" class="default">
    <fieldset>
        <legend><?= _('Moses-IDs zu Stud.IP-Räumen zuordnen') ?></legend>

        <p>
            <?= _('Liest Gebäude und Räume aus der Moses-API und speichert Zuordnungen '
                . 'in <code>moses_import_mappings</code>. Bereits zugeordnete Moses-IDs '
                . 'werden übersprungen. Treffer erfolgen über eid, Name und Gebäude.') ?>
        </p>

    <? if ($has_api): ?>
        <p>
            <?= _('API:') ?>
            <code><?= htmlReady($api_url) ?></code>
        </p>
    <? else: ?>
        <p class="message message_error">
            <?= _('Moses-API ist nicht konfiguriert. Bitte zuerst URL und Token '
                . 'unter Einstellungen hinterlegen.') ?>
        </p>
    <? endif; ?>
    </fieldset>

    <footer>
        <?= Studip\Button::createAccept(
            _('Zuordnung starten'),
            'sync',
            $has_api ? [] : ['disabled' => true]
        ) ?>
    </footer>
</form>
