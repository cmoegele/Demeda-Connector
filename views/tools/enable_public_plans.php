<?php
/**
 * @var ToolsController $controller
 * @var bool $resources_show_public
 * @var int $public_room_count
 * @var int $total_room_count
 */
?>
<form action="<?= $controller->execute_enable_public_plans() ?>" method="post" class="default">
    <fieldset>
        <legend><?= _('Phase 1: Öffentliche Belegungspläne aktivieren') ?></legend>

        <p>
            <?= _('Setzt RESOURCES_SHOW_PUBLIC_ROOM_PLANS und markiert konfigurierte '
                . '(oder alle) Räume als öffentlich sichtbar.') ?>
        </p>

        <ul>
            <li>
                <?= _('RESOURCES_SHOW_PUBLIC_ROOM_PLANS:') ?>
                <strong><?= $resources_show_public ? _('aktiv') : _('inaktiv') ?></strong>
            </li>
            <li>
                <?= sprintf(
                    _('Öffentliche Räume: %1$u von %2$u'),
                    $public_room_count,
                    $total_room_count
                ) ?>
            </li>
        </ul>
    </fieldset>

    <footer>
        <?= Studip\Button::createAccept(_('Jetzt aktivieren'), 'enable') ?>
    </footer>
</form>
