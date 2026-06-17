<?php
/**
 * @var ToolsController $controller
 * @var Institute[] $institutes
 */
?>
<form action="<?= $controller->execute_purge_groups() ?>" method="post" class="default">
    <fieldset>
        <legend><?= _('Gruppen aufräumen') ?></legend>

        <p>
            <?= _('Hierüber werden die Gruppen von allen Terminen entfernt, '
                . 'denen ohnehin alle Gruppen zugeordnet sind.') ?>
            <?= _('Dabei werden die Veranstaltungen des gewählten Semesters '
                . 'und der konfigurierten, folgenden Einrichtungen und deren '
                . 'untergordneten Einrichtungen behandelt.') ?>
        </p>

        <ul>
        <? foreach ($institutes as $institute): ?>
            <li>
                <?= htmlReady($institute->getFullname()) ?>
            </li>
        <? endforeach; ?>
        </ul><br><br>

        <label>
            <span class="required"><?= _('Semester wählen') ?></span>
            <select name="semester_id" required>
                <option value=""></option>
            <? foreach (array_reverse(Semester::getAll()) as $semester): ?>
                <option value="<?= htmlReady($semester->id) ?>">
                    <?= htmlReady($semester->name) ?>
                </option>
            <? endforeach; ?>
            </select>
        </label>
    </fieldset>

    <footer>
        <?= Studip\Button::createAccept(_('Starten')) ?>
    </footer>
</form>
