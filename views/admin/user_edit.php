<form action="<?= $controller->link_for('admin/user_store', $user) ?>" method="post" class="default">
    <fieldset>
        <legend><?= $user->isNew() ? _('Nutzer anlegen') : _('Nutzer bearbeiten') ?></legend>

        <label>
            <?= _('Nutzername') ?>
            <input type="text" required name="username" value="<?= htmlReady($user->username) ?>">
        </label>

        <label>
            <?= _('Passwort') ?>
            <input type="text" required name="password" value="<?= htmlReady($user->password) ?>">
        </label>

        <label>
            <input type="checkbox" name="blocked" value="1" <? if ($user->blocked) echo 'checked'; ?>>
            <?= _('Gesperrt') ?>
        </label>
    </fieldset>

    <footer data-dialog-button>
        <?= Studip\Button::createAccept(_('Speichern')) ?>
    </footer>
</form>
