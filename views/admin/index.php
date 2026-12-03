<?php
/**
 * @var string $api_url
 * @var string $api_token
 * @var Building[] $buildings
 * @var AdminController $controller
 * @var Institute[] $faculties
 * @var string[] $institutes
 * @var string[] $rooms
 * @var string[] $requestable_rooms
 * @var Fach[] $subjects
 * @var Abschluss[] $degrees
 * @var string $subject_id
 * @var string $degree_id
 * @var string[] $type_paths
 * @var string[] $units
 * @var Location[] $locations
 * @var string $location_id
 * @var bool $kiosk_booking_enabled
 * @var User|null $user
 */
?>
<form action="<?= $controller->store() ?>" method="post" class="default">
    <fieldset>
        <legend><?= _('Einstellungen der Schnittstelle') ?></legend>

        <label>
            <?= _('Daten dieser Fakultäten/Einrichtungen berücksichtigen') ?>
            <select name="institute_ids[]" multiple class="nested-select">
            <? foreach ($faculties as $faculty): ?>
                <option value="<?= htmlReady($faculty->id) ?>" class="nested-item-header" <? if (in_array($faculty->id, $institutes)) echo 'selected'; ?>>
                    <?= htmlReady($faculty->name) ?>
                </option>
              <? foreach ($faculty->sub_institutes as $institute): ?>
                <option value="<?= htmlReady($institute->id) ?>" class="nested-item" <? if (in_array($institute->id, $institutes)) echo 'selected'; ?>>
                    <?= htmlReady($institute->name) ?>
                </option>
              <? endforeach; ?>
            <? endforeach; ?>
            </select>
        </label>

        <label>
            <?= _('Zu berücksichtigendes Fach') ?>
            <select name="subject_id" required>
            <? foreach ($subjects as $subject): ?>
                <option value="<?= htmlReady($subject->id) ?>" <? if ($subject->id === $subject_id) echo 'selected'; ?>>
                    <?= htmlReady($subject->name) ?>
                </option>
            <? endforeach; ?>
            </select>
        </label>

        <label>
            <?= _('Zu berücksichtigender Abschluss') ?>
            <select name="degree_id" required>
            <? foreach ($degrees as $degree): ?>
                <option value="<?= htmlReady($degree->id) ?>" <? if ($degree->id === $degree_id) echo 'selected'; ?>>
                    <?= htmlReady($degree->name) ?>
                </option>
            <? endforeach; ?>
            </select>
        </label>

        <label>
            <?= _('Räume, für die Buchungen erstellt werden') ?>
            <select name="rooms[]" multiple class="nested-select">
            <? foreach ($buildings as $building): ?>
                <option class="nested-item-header" disabled>
                    <?= htmlReady($building->getFullName()) ?>
                </option>
                <? foreach ($building->rooms as $room): ?>
                    <option value="<?= htmlReady($room->id) ?>" class="nested-item" <? if (in_array($room->id, $rooms)) echo 'selected'; ?>>
                        <?= htmlReady($room->name) ?>
                    </option>
                <? endforeach; ?>
            <? endforeach; ?>
            </select>
        </label>

        <label>
            <?= _('Räume, für die lediglich Anfragen erstellt werden') ?>
            <select name="requestable_rooms[]" multiple class="nested-select">
            <? foreach ($buildings as $building): ?>
                <option class="nested-item-header" disabled>
                    <?= htmlReady($building->getFullName()) ?>
                </option>
                <? foreach ($building->rooms as $room): ?>
                    <option value="<?= htmlReady($room->id) ?>" class="nested-item" <? if (in_array($room->id, $requestable_rooms)) echo 'selected'; ?>>
                        <?= htmlReady($room->name) ?>
                    </option>
                <? endforeach; ?>
            <? endforeach; ?>
            </select>
        </label>

        <label>
            <?= _('Organisationseinheiten für die Räume') ?>
            <select name="organisational_units[]" multiple class="nested-select">
            <? foreach ($faculties as $faculty): ?>
                <option value="<?= htmlReady($faculty->id) ?>" class="nested-item-header" <? if (in_array($faculty->id, $units)) echo 'selected'; ?>>
                    <?= htmlReady($faculty->name) ?>
                </option>
                <? foreach ($faculty->sub_institutes as $institute): ?>
                    <option value="<?= htmlReady($institute->id) ?>" class="nested-item" <? if (in_array($institute->id, $units)) echo 'selected'; ?>>
                        <?= htmlReady($institute->name) ?>
                    </option>
                <? endforeach; ?>
            <? endforeach; ?>
            </select>
        </label>

        <label>
            <?= _('Standort für importierte Gebäude') ?>
            <select name="location_id">
                <option value="">
                    <?= _('Ersten konfigurierten Standort verwenden') ?>
                </option>
            <? foreach ($locations as $location): ?>
                <option value="<?= htmlReady($location->id) ?>" <? if ($location->id === $location_id) echo 'selected'; ?>>
                    <?= htmlReady($location->name) ?>
                </option>
            <? endforeach; ?>
            </select>
        </label>

        <label>
            <input type="checkbox" name="kiosk_booking_enabled" value="1" <? if (!empty($kiosk_booking_enabled)) echo 'checked'; ?>>
            <?= _('Raumbuchung am Türschild und im Browser anbieten') ?>
        </label>
        <p class="small">
            <?= _('Ausgeschaltet gibt es weder Buchen noch Stornieren. Der Belegungsplan bleibt sichtbar.') ?>
        </p>

        <label>
            <?= _('URL zur API') ?>
            <input type="url" name="api_url" required
                   value="<?= htmlReady($api_url) ?>">
        </label>

        <label>
            <?= _('Authentication API für die API') ?>
            <input type="text" name="api_token" required
                   value="<?= htmlReady($api_token) ?>">
        </label>
    </fieldset>

    <footer>
        <?= Studip\Button::createAccept(_('Speichern')) ?>
    </footer>
</form>

<hr>

<h2>URLs</h2>
<ul>
<? foreach ($type_paths as $class => $url): ?>
    <li>
        <a href="<?= htmlReady($url) ?>" target="_blank">
            <?= htmlReady($class) ?>
        </a>
    </li>
<? endforeach; ?>
</ul>
