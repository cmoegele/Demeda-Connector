<?php
/**
 * @var ToolsController $controller
 */
?>
<form action="<?= $controller->execute_moses_csv_import() ?>"
      method="post"
      enctype="multipart/form-data"
      class="default">
    <fieldset>
        <legend><?= _('Moses-CSV (manueller Export) importieren') ?></legend>

        <p>
            <?= _('Importiert Raumtermine aus einem Moses-CSV-Export in '
                . '<code>resource_bookings</code> für den Kioskmodus. '
                . 'Online-Termine/Ohne-Ort werden übersprungen. '
                . 'Vorherige CSV-Importe werden vor jedem Lauf ersetzt.') ?>
        </p>

        <label>
            <?= _('CSV-Datei') ?>
            <input type="file" name="csv_file" accept=".csv,text/csv" required>
        </label>
    </fieldset>

    <footer>
        <?= Studip\Button::createAccept(_('CSV importieren'), 'import') ?>
    </footer>
</form>
