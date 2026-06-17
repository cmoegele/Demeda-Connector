<?php
/**
 * @var AdminController $controller
 * @var bool $isRoot
 */
?>
<?php
$import_steps = [
    'buildings'  => _('Import der Gebäude'),
    'rooms'      => _('Import der Räume'),
    'basegroups' => _('Import der Basisgruppen'),
    'dates'      => _('Import der Veranstaltungsdaten'),
    'cleanup_bg' => _('Aufräumen der Basisgruppen'),
    'cleanup'    => _('Aufräumen der Veranstaltungsdaten'),
];
?>
<form action="<?= $controller->do_import() ?>" method="post" class="default">
    <fieldset>
        <legend><?= _('Daten von Moses importieren') ?></legend>

        <label>
            <span class="required"><?= _('Semester auswählen') ?></span>
            <select name="semester_id" required>
            <? foreach (array_reverse(Semester::getAll()) as $semester): ?>
                <option value="<?= htmlReady($semester->id) ?>" <? if ($semester->id === Semester::findNext()->id) echo 'selected'; ?>>
                    <?= htmlReady($semester->name) ?>
                </option>
            <? endforeach; ?>
            </select>
        </label>


        <label>
            <?= _('Fachsemester auswählen') ?>
            <select name="fachsemester[]" multiple class="nested-select">
                <option value="" class="is-placeholder">
                    <?= _('Alle Fachsemester') ?>
                </option>
            <? foreach (range(1, 20) as $fachsemester): ?>
                <option value="<?= $fachsemester ?>">
                    <?= sprintf(_('%u. Fachsemester'), $fachsemester) ?>
                </option>
            <? endforeach; ?>
            </select>
        </label>
    </fieldset>

<? if ($isRoot): ?>
    <fieldset>
        <legend><?= _('Auszuführende Schritte') ?></legend>

        <ol>
        <? foreach ($import_steps as $key => $label): ?>
            <li>
                <label>
                    <input type="checkbox" name="executed_steps[]" value="<?= htmlReady($key) ?>" checked>
                    <?= htmlReady($label) ?>
                </label>
            </li>
        <? endforeach; ?>
        </ol>
    </fieldset>

    <fieldset>
        <legend><?= _('Erweiterte Einstellungen') ?></legend>

        <label>
            <?= _('Nur die folgenden Moses-IDs berücksichtigen') ?>
            <small>(<?= _('Eine ID pro Zeile') ?>)</small>

            <textarea name="include_moses_ids"></textarea>
        </label>
    </fieldset>
<? endif; ?>

    <footer>
        <?= Studip\Button::createAccept(_('Import starten')) ?>
        &nbsp;
        &nbsp;
        &nbsp;
        <?= Studip\Button::create(
            _('Anmeldungen importieren'),
            'dates',
            ['formaction' => $controller->import_dates()]
        ) ?>
    </footer>
</form>
