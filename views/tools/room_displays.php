<?php
/**
 * @var ToolsController $controller
 * @var array<int, array{id: string, name: string, building: string, public: bool, url: string}> $rooms
 */
$public_rooms  = array_filter($rooms, static fn ($r) => $r['public']);
$private_rooms = array_filter($rooms, static fn ($r) => !$r['public']);
?>
<section class="contentbox">
    <header>
        <h1><?= _('Raumdisplay-Links (Kiosk)') ?></h1>
    </header>
    <section>
        <p>
            <?= _('Diese Links eignen sich als Startseite auf Tablets am Raum. '
                . 'Voraussetzung: Raum hat „Belegungsplan öffentlich" aktiviert und '
                . 'RESOURCES_ENABLE ist aktiv.') ?>
        </p>

    <? if ($public_rooms): ?>
        <h2><?= _('Öffentliche Räume (Kiosk aktiv)') ?></h2>
        <table class="default">
            <thead>
                <tr>
                    <th><?= _('Gebäude') ?></th>
                    <th><?= _('Raum') ?></th>
                    <th><?= _('Kiosk öffnen') ?></th>
                    <th><?= _('URL') ?></th>
                </tr>
            </thead>
            <tbody>
            <? foreach ($public_rooms as $room): ?>
                <tr>
                    <td><?= htmlReady($room['building']) ?></td>
                    <td><?= htmlReady($room['name']) ?></td>
                    <td>
                        <a href="<?= htmlReady($room['url']) ?>"
                           target="_blank"
                           rel="noopener">
                            <?= _('Kiosk') ?> ↗
                        </a>
                    </td>
                    <td>
                        <code style="font-size:.8em;word-break:break-all"><?= htmlReady($room['url']) ?></code>
                    </td>
                </tr>
            <? endforeach ?>
            </tbody>
        </table>
    <? else: ?>
        <p class="message message_error">
            <?= _('Noch kein Raum ist öffentlich. Bitte zuerst unter '
                . '„Öffentliche Belegungspläne" die gewünschten Räume freischalten.') ?>
        </p>
    <? endif; ?>

    <? if ($private_rooms): ?>
        <details style="margin-top:1.5rem">
            <summary style="cursor:pointer">
                <?= sprintf(_('%u nicht-öffentliche Räume (kein Kiosk)'), count($private_rooms)) ?>
            </summary>
            <table class="default" style="margin-top:.5rem">
                <thead>
                    <tr>
                        <th><?= _('Gebäude') ?></th>
                        <th><?= _('Raum') ?></th>
                    </tr>
                </thead>
                <tbody>
                <? foreach ($private_rooms as $room): ?>
                    <tr>
                        <td><?= htmlReady($room['building']) ?></td>
                        <td><?= htmlReady($room['name']) ?></td>
                    </tr>
                <? endforeach ?>
                </tbody>
            </table>
        </details>
    <? endif; ?>
    </section>
</section>
