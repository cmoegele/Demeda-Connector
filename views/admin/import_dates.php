<?php
/**
 * @var string $moses_semester_id
 * @var Semester $semester
 * @var AdminController $controller
 */
?>
<form data-vue-plugin-app="DateImporter"
     data-vue-plugin-app-data="<?= htmlReady(json_encode([
         'sseUrl'     => $controller->import_dates_sse($moses_semester_id),
     ])) ?>"
     v-cloak
      class="default moses-import"
     @submit.prevent>

    <fieldset>
        <legend>
            <?= _('Import der Anmeldungen') ?>
            / <?= htmlReady($semester->name) ?>
        </legend>

        <div>
            <?= _('<strong>{{userCount}} Personen</strong> wurden in <strong>{{courseCount}} Veranstaltungen</strong> und <strong>{{groupCount}} Gruppen</strong> eingetragen.') ?>
        </div>

        <label>
            <input type="checkbox" v-model="showDetails">
            <?= _('Details anzeigen') ?>
        </label>

        <div class="progress">
            <progress :max='total' :value='current'></progress>
            <span class="progress-percentage">{{ percentage.toFixed(2) }}%</span>
        </div>

        <div v-if="eta">
            <?= _('Voraussichtliche Restdauer: ') ?>
            {{ eta }}
        </div>
    </fieldset>

    <footer>
    <? if (User::findCurrent()->perms === 'root'): ?>
        <button class="button" @click="stop()"><?= _('Stop') ?></button>
    <? endif; ?>
        <?= Studip\LinkButton::createCancel(
            _('Abbrechen'),
            $controller->importURL(),
            ['v-if' => '!done']
        ) ?>
        <?= Studip\LinkButton::createCancel(
            _('Zurück'),
            $controller->importURL(),
            ['v-if' => 'done']
        ) ?>
    </footer>

    <fieldset v-if="showDetails" style="margin-top: 1em;">
        <legend>
            <?= _('Details') ?>
            <small>
                (<?= _('Nur die letzten {{ logMax }} Einträge werden angezeigt') ?>)
            </small>
        </legend>

        <ul ref="log"></ul>
    </fieldset>
</form>
