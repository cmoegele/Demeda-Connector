<form action="#" method="post">
    <table class="default">
        <caption><?= _('Nutzerverwaltung') ?></caption>
        <colgroup>
            <col>
            <col style="width: 10%">
            <col style="width: 10%">
            <col style="width: 10%">
        </colgroup>
        <thead>
            <tr>
                <th><?= _('Nutzername') ?></th>
                <th><?= _('# Token') ?></th>
                <th><?= _('Gesperrt?') ?></th>
                <th class="actions"><?= _('Aktionen') ?></th>
            </tr>
        </thead>
        <tbody>
        <? if (!$users): ?>
            <tr>
                <td colspan="4" style="text-align: center">
                    <?= _('Es wurden noch keine Nutzer angelegt') ?>
                    <br>
                    <?= Studip\LinkButton::create(
                        _('Nutzer anlegen'),
                        $controller->url_for('admin/user_edit'),
                        ['data-dialog' => 'size=auto']
                    ) ?>
                </td>
            </tr>
        <? endif; ?>
        <? foreach ($users as $user): ?>
            <tr id="user-<?= htmlReady($user->id) ?>">
                <td><?= htmlReady($user->username) ?></td>
                <td><?= count($user->tokens) ?></td>
                <td>
                    <?= Icon::create($user->blocked ? 'checkbox-checked' : 'checkbox-unchecked', Icon::ROLE_INFO) ?>
                </td>
                <td class="actions">
                    <a href="<?= $controller->link_for('admin/user_edit', $user) ?>" data-dialog="size=auto">
                        <?= Icon::create('edit')->asImg(['title' => _('Nutzer bearbeiten')]) ?>
                    </a>
                    <a href="<?= $controller->link_for('admin/reset_token', $user) ?>" data-confirm="<?= _('Wollen Sie alle Token des Nutzers wirklich löschen?') ?>">
                        <?= Icon::create('refresh')->asImg(['title' => _('Token zurücksetzen')]) ?>
                    </a>
                    <?= Icon::create('trash')->asInput([
                        'title'        => _('Nutzer löschen'),
                        'formaction'   => $controller->url_for('admin/user_delete', $user),
                        'data-confirm' => _('Wollen Sie den Nutzer wirklich löschen?'),
                    ]) ?>
                </td>
            </tr>
        <? endforeach; ?>
        </tbody>
    </table>
</form>
