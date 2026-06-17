<?php
/**
 * @var ToolsController $controller
 * @var array<int, array{name: string, seats: int, exam_wide: int, exam_narrow: int, external_id: string}> $room_definitions
 */
?>
<form action="<?= $controller->execute_seed_lgb_rooms() ?>" method="post" class="default">
    <fieldset>
        <legend><?= _('LGB-Beispielräume anlegen') ?></legend>

        <p>
            <?= _('Legt exemplarische Räume im Gebäude „Lehrgebäude“ (LGB) an, '
                . 'sofern sie dort noch nicht existieren. Bereits vorhandene Räume '
                . 'gleichen Namens werden übersprungen.') ?>
        </p>

        <table class="default">
            <thead>
                <tr>
                    <th><?= _('Raum') ?></th>
                    <th><?= _('Plätze') ?></th>
                    <th><?= _('Klausur (weit)') ?></th>
                    <th><?= _('Klausur (eng)') ?></th>
                </tr>
            </thead>
            <tbody>
            <? foreach ($room_definitions as $room): ?>
                <tr>
                    <td><?= htmlReady($room['name']) ?></td>
                    <td><?= (int) $room['seats'] ?></td>
                    <td><?= (int) $room['exam_wide'] ?></td>
                    <td><?= (int) $room['exam_narrow'] ?></td>
                </tr>
            <? endforeach; ?>
            </tbody>
        </table>
    </fieldset>

    <footer>
        <?= Studip\Button::createAccept(_('Räume anlegen')) ?>
    </footer>
</form>
