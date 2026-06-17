<?php

use MosesConnector\Types\Traits\PersonTrait;

/**
 * @property MosesConnector $plugin
 */
class ToolsController extends PluginController
{
    use PersonTrait;

    protected $_autobind = true;

    public function before_filter(&$action, &$args)
    {
        parent::before_filter($action, $args);

        if (User::findCurrent()->perms !== 'root') {
            throw new AccessDeniedException();
        }

        Navigation::activateItem('/contents/moses-connector/tools');
        PageLayout::setTitle(_('Moses-Schnittstelle'));

        $views = Sidebar::get()->addWidget(new ViewsWidget());
        $views->addLink(
            _('Gruppen aufräumen'),
            $this->purge_groupsURL()
        )->setActive($action === 'purge_groups');
        $views->addLink(
            _('Kurseinschreibungsschulung-Export'),
            $this->course_enrolment_training_exportURL()
        )->setActive($action === 'course_enrolment_training_export');
        $views->addLink(
            _('LGB-Beispielräume'),
            $this->seed_lgb_roomsURL()
        )->setActive($action === 'seed_lgb_rooms');
        $views->addLink(
            _('Moses-ID-Zuordnung'),
            $this->sync_room_mappingsURL()
        )->setActive($action === 'sync_room_mappings');
        $views->addLink(
            _('Moses-CSV importieren'),
            $this->moses_csv_importURL()
        )->setActive($action === 'moses_csv_import');
        $views->addLink(
            _('Raumdisplays'),
            $this->room_displaysURL()
        )->setActive($action === 'room_displays');
        $views->addLink(
            _('Öffentliche Belegungspläne'),
            $this->enable_public_plansURL()
        )->setActive($action === 'enable_public_plans');
    }

    public function purge_groups_action()
    {
        $this->institutes = Institute::findMany(
            Config::get()->MOSES_INSTITUTES
        );
    }

    public function execute_purge_groups_action()
    {
        $GLOBALS['perm']->check('root');

        if (!Request::isPost()) {
            throw new MethodNotAllowedException();
        }

        $changed = [];

        Course::findEachBySQL(
            function (Course $course) use (&$changed): void {
                $group_count = count($course->statusgruppen);

                if ($group_count === 0) {
                    return;
                }

                foreach ($course->dates as $date) {
                    /** @var CourseDate $date */
                    if (count($date->statusgruppen) !== $group_count) {
                        continue;
                    }

                    $query = "DELETE FROM `termin_related_groups`
                              WHERE `termin_id` = ?";
                    DBManager::get()->execute($query, [$date->id]);

                    if (!isset($changed[$course->getFullname()])) {
                        $changed[$course->getFullname()] = [];
                    }
                    $changed[$course->getFullname()][] = $date->getFullname();
                }
            },
            "LEFT JOIN `semester_courses` ON `Seminar_id` = `course_id`
             WHERE (
                `semester_courses`.`semester_id` IS NULL
                OR `semester_courses`.`semester_id` = ?
             ) AND `seminare`.`Institut_id` IN (?)",
            [
                Request::option('semester_id'),
                $this->getConfiguredInstituteIds(),
            ]
        );

        if (count($changed) > 0) {
            PageLayout::postSuccess(sprintf(
                _('Es wurden bei %u Terminen von %u Veranstaltungen Änderungen vorgenommen'),
                array_sum(array_map('count', $changed)),
                count($changed)
            ));
        } else {
            PageLayout::postInfo(_('Es wurden keine Änderungen vorgenommen.'));
        }

        $this->redirect($this->purge_groupsURL());
    }

    private function getConfiguredInstituteIds(): array
    {
        $institute_ids = [];

        Institute::findEachMany(
            function (Institute $institute) use (&$institute_ids) {
                $institute_ids[] = $institute->id;
                foreach ($institute->sub_institutes as $inst) {
                    $institute_ids[] = $inst->id;
                }
            },
            Config::get()->MOSES_INSTITUTES
        );

        return array_unique($institute_ids);
    }

    public function course_enrolment_training_export_action()
    {
        $this->semesters = array_reverse(Semester::getAll());
        $this->current_semester = Semester::findCurrent();
    }

    public function execute_course_enrolment_training_export_action()
    {
        if (!Request::isPost()) {
            throw new MethodNotAllowedException();
        }

        $this->subject_id = \Config::get()->MOSES_SUBJECT_ID;

        $semester_id = Request::option('semester_id');
        $semester = Semester::find($semester_id);

        $data = [];

        $this->getStudents(function (\User $user) use (&$data, $semester) {
            $studycourse = $user->studycourses->findOneBy('fach_id', $this->subject_id);
            if (!$studycourse) {
                return null;
            }

            if ($studycourse->semester == 1) {
                return null;
            }

            $data[] = [
                $user->id,
                -1,
                $studycourse->semester
            ];
        });

        $this->render_csv(
            $data,
            FileManager::cleanFileName(sprintf(
                'Kurseinschreibungsschulung-Export-%s-%s.csv',
                    (string) ($semester->semester_token ?? $semester->name),
                date('YmdHis')
            ))
        );
    }

    public function seed_lgb_rooms_action(): void
    {
        $this->room_definitions = \MosesConnector\Seed\LgbRoomsSeeder::getRoomDefinitions();
    }

    public function execute_seed_lgb_rooms_action(): void
    {
        if (!Request::isPost()) {
            throw new MethodNotAllowedException();
        }

        $result = (new \MosesConnector\Seed\LgbRoomsSeeder())->seed();

        if ($result['building']) {
            $messages = [
                sprintf(
                    _('Gebäude: %s'),
                    $result['building']->getFullName()
                ),
            ];

            if ($result['created'] > 0) {
                $messages[] = sprintf(
                    _('%u Räume wurden angelegt: %s'),
                    $result['created'],
                    implode(', ', $result['rooms'])
                );
            }

            if ($result['skipped'] > 0) {
                $messages[] = sprintf(
                    _('%u Räume wurden übersprungen (bereits vorhanden).'),
                    $result['skipped']
                );
            }

            if (count($result['errors']) > 0) {
                PageLayout::postError(_('Import mit Fehlern abgeschlossen'), array_merge($messages, $result['errors']));
            } elseif ($result['created'] > 0) {
                PageLayout::postSuccess(_('LGB-Beispielräume wurden angelegt.'), $messages);
            } else {
                PageLayout::postInfo(_('Alle Räume waren bereits vorhanden.'), $messages);
            }
        } else {
            PageLayout::postError(_('Räume konnten nicht angelegt werden.'), $result['errors']);
        }

        $this->redirect($this->seed_lgb_roomsURL());
    }

    public function sync_room_mappings_action(): void
    {
        $this->api_url = Config::get()->MOSES_API_URL;
        $this->has_api = (bool) ($this->api_url && Config::get()->MOSES_API_TOKEN);
    }

    public function execute_sync_room_mappings_action(): void
    {
        if (!Request::isPost()) {
            throw new MethodNotAllowedException();
        }

        $mapper = new \MosesConnector\ResourceIdMapper(\MosesConnector\MosesAPI::getInstance());
        $result = $mapper->sync();

        $messages = [
            sprintf(
                _('Gebäude: %u zugeordnet, %u übersprungen, %u ohne Treffer.'),
                $result['buildings']['mapped'],
                $result['buildings']['skipped'],
                count($result['buildings']['unmatched'])
            ),
            sprintf(
                _('Räume: %u zugeordnet, %u übersprungen, %u ohne Treffer.'),
                $result['rooms']['mapped'],
                $result['rooms']['skipped'],
                count($result['rooms']['unmatched'])
            ),
        ];

        $errors = [];
        foreach ($result['rooms']['unmatched'] as $row) {
            $errors[] = sprintf(
                'Raum Moses #%s „%s“',
                $row['moses_id'] ?? '?',
                $row['name'] ?? ''
            );
        }
        foreach ($result['buildings']['unmatched'] as $row) {
            $errors[] = sprintf(
                'Gebäude Moses #%s „%s“',
                $row['moses_id'] ?? '?',
                $row['name'] ?? ''
            );
        }

        if ($result['rooms']['mapped'] > 0 || $result['buildings']['mapped'] > 0) {
            PageLayout::postSuccess(_('Moses-IDs wurden zugeordnet.'), $messages);
        } else {
            PageLayout::postInfo(_('Keine neuen Zuordnungen erstellt.'), $messages);
        }

        if ($errors) {
            PageLayout::postError(_('Folgende Moses-Einträge haben keinen Stud.IP-Treffer'), $errors);
        }

        $this->redirect($this->sync_room_mappingsURL());
    }

    public function moses_csv_import_action(): void
    {
    }

    public function test_action(): void
    {
    }

    public function execute_moses_csv_import_action(): void
    {
        if (!Request::isPost()) {
            throw new MethodNotAllowedException();
        }

        $upload = $_FILES['csv_file'] ?? null;
        if (!$upload || !is_array($upload)) {
            PageLayout::postError(_('Bitte eine CSV-Datei auswählen.'));
            $this->redirect($this->moses_csv_importURL());
            return;
        }

        if ((int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            PageLayout::postError(_('Die Datei konnte nicht hochgeladen werden.'));
            $this->redirect($this->moses_csv_importURL());
            return;
        }

        $tmp_file = (string) ($upload['tmp_name'] ?? '');
        $filename = trim((string) ($upload['name'] ?? 'upload.csv'));
        if ($tmp_file === '' || !is_uploaded_file($tmp_file)) {
            PageLayout::postError(_('Ungültige Upload-Datei.'));
            $this->redirect($this->moses_csv_importURL());
            return;
        }

        try {
            $result = (new \MosesConnector\MosesCsvScheduleImporter())
                ->importFile($tmp_file, $filename);
        } catch (Throwable $e) {
            PageLayout::postError(
                _('CSV-Import fehlgeschlagen.'),
                [htmlReady($e->getMessage())]
            );
            $this->redirect($this->moses_csv_importURL());
            return;
        }

        $messages = [
            sprintf(_('Quelle: %s'), htmlReady($result['source'])),
            sprintf(_('Zeilen gelesen: %u'), $result['rows']),
            sprintf(_('Importiert: %u'), $result['imported']),
            sprintf(_('Übersprungen (Online/ohne Ort): %u'), $result['skipped_online']),
            sprintf(_('Übersprungen (ohne Zeit): %u'), $result['skipped_no_time']),
            sprintf(_('Übersprungen (Raum nicht gemappt): %u'), $result['skipped_nomap']),
            sprintf(_('Vorherige CSV-Buchungen gelöscht: %u'), $result['deleted']),
        ];

        if ($result['imported'] > 0) {
            PageLayout::postSuccess(_('Moses-CSV wurde importiert.'), $messages);
        } else {
            PageLayout::postInfo(_('Keine importierbaren Termine gefunden.'), $messages);
        }

        if ($result['unmapped_examples']) {
            PageLayout::postError(
                _('Nicht zuordenbare Räume (Beispiele)'),
                $result['unmapped_examples']
            );
        }

        $this->redirect($this->moses_csv_importURL());
    }

    public function room_displays_action(): void
    {
        $this->rooms = [];
        foreach (Room::findAll() ?: [] as $room) {
            $this->rooms[] = [
                'id'       => $room->id,
                'name'     => $room->name,
                'building' => $room->building ? $room->building->name : '',
                'public'   => (bool) $room->booking_plan_is_public,
                'url'      => PluginEngine::getURL(
                    $this->plugin,
                    [],
                    'room_display/index/' . $room->id
                ),
            ];
        }
    }

    public function enable_public_plans_action(): void
    {
        $this->resources_show_public = (bool) Config::get()->RESOURCES_SHOW_PUBLIC_ROOM_PLANS;
        $this->public_room_count = count(array_filter(
            Room::findAll() ?: [],
            static fn (Room $room): bool => (bool) $room->booking_plan_is_public
        ));
        $this->total_room_count = count(Room::findAll() ?: []);
    }

    public function execute_enable_public_plans_action(): void
    {
        if (!Request::isPost()) {
            throw new MethodNotAllowedException();
        }

        $result = \MosesConnector\RoomDisplay\PublicPlanSetup::enable();

        PageLayout::postSuccess(
            _('Öffentliche Belegungspläne wurden aktiviert.'),
            [
                sprintf(
                    _('Räume aktualisiert: %u'),
                    $result['rooms_updated']
                ),
                sprintf(
                    _('RESOURCES_SHOW_PUBLIC_ROOM_PLANS: %s'),
                    $result['resources_show_public'] ? _('ja') : _('nein')
                ),
            ]
        );

        $this->redirect($this->enable_public_plansURL());
    }
}
