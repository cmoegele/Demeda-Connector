<?php
use MosesConnector\Models\BaseGroup;

/**
 * @var AdminController $controller
 * @var BaseGroup[] $groups
 * @var Semester $semester
 * @var string $semester_id
 */
?>
<form action="#" method="post">
    <table class="default">
        <caption>
            <?= sprintf(_('Basisgruppen für das %s') , htmlReady($semester->name)) ?>
        </caption>
        <thead>
            <tr>
                <th><?= _('Name') ?></th>
                <th><?= _('Personen') ?></th>
                <th class="actions"><?= _('Aktionen') ?></th>
            </tr>
        </thead>
        <tbody>
        <? if (count($groups) === 0): ?>
            <tr>
                <td colspan="3" style="text-align: center;">
                    <?= _('Es wurden noch keine Basisgruppen für dieses Semester angelegt.') ?>
                    <br>
                    <?= Studip\LinkButton::create(
                        _('Basisgruppe erstellen'),
                        $controller->edit_group(['semester_id' => $semester_id]),
                        ['data-dialog' => 'buttons=false']
                    ) ?>
                </td>
            </tr>
        <? endif; ?>
        <? foreach ($groups as $group): ?>
            <tr>
                <td>
                    <?= htmlReady($group->name) ?>
                </td>
                <td>
                    <?= count($group->members) ?>
                </td>
                <td class="actions">
                    <a href="<?= $controller->edit_group($group) ?>" data-dialog="buttons=false">
                        <?= Icon::create('edit')->asImg(['title' => _('Gruppe bearbeiten')]) ?>
                    </a>
                    <?= Icon::create('trash')->asInput([
                        'data-confirm' => _('Soll die Gruppe wirklich gelöscht werden?'),
                        'formaction'   => $controller->delete_groupURL($group),
                    ]) ?>
                </td>
            </tr>
        <? endforeach; ?>
        </tbody>
    </table>
</form>
