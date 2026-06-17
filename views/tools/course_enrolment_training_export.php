<?php
/**
 * @var ToolsController $controller
 * @var Semester[] $semesters
 * @var Semester $current_semester
 */
?>
<form action="<?= $controller->execute_course_enrolment_training_export() ?>" method="post" class="default">
    <fieldset>
        <legend><?= _('Export für die Kurseinschreibungsschulung') ?></legend>

        <label>
            <?= _('Semester wählen') ?>
            <select name="semester_id" required>
            <? foreach ($semesters as $semester): ?>
                <option value="<?= htmlReady($semester->id) ?>"
                        <? if ($semester->id === $current_semester->id) echo 'selected'; ?>
                >
                    <?= htmlReady($semester->name) ?>
                </option>
            <? endforeach; ?>
            </select>
        </label>
    </fieldset>

    <footer>
        <?= Studip\Button::createAccept(_('Export starten')) ?>
    </footer>
</form>
