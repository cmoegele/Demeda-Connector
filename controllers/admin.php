<?php

use MosesConnector\Importer;
use MosesConnector\Models\BaseGroup;
use MosesConnector\Models\BaseGroupMember;

/**
 * @property MosesConnector $plugin
 */
class AdminController extends PluginController
{
    protected $_autobind = true;

    public function before_filter(&$action, &$args)
    {
        parent::before_filter($action, $args);

        if (!$this->plugin->isAdmin()) {
            throw new AccessDeniedException();
        }

        PageLayout::setTitle(_('Moses-Schnittstelle'));
    }

    public function index_action()
    {
        Navigation::activateItem('/contents/moses-connector/index');

        $this->institutes        = Config::get()->MOSES_INSTITUTES ?: [];
        $this->subject_id        = Config::get()->MOSES_SUBJECT_ID ?: '';
        $this->degree_id         = Config::get()->MOSES_DEGREE_ID ?: '';
        $this->rooms             = Config::get()->MOSES_ROOMS ?: [];
        $this->requestable_rooms = Config::get()->MOSES_REQUESTABLE_ROOMS ?: [];
        $this->api_url           = Config::get()->MOSES_API_URL ?: '';
        $this->api_token         = Config::get()->MOSES_API_TOKEN ?: '';
        $this->units             = Config::get()->MOSES_ORGANISATIONSEINHEITEN ?: [];

        $this->faculties = Institute::findBySQL("Institut_id = fakultaets_id ORDER BY type DESC, Name ASC");
        $this->subjects  = Fach::findBySQL('1 ORDER BY name ASC');
        $this->degrees   = Abschluss::findBySQL('1 ORDER BY name ASC');

        $this->buildings = Building::findAll();
        $this->locations = Location::findAll();
        $this->location_id = Config::get()->MOSES_LOCATION_ID ?: '';
        $this->kiosk_booking_enabled = \MosesConnector\RoomDisplay\KioskBookingPolicy::isEnabled();

        //
        $this->type_paths = $this->getTypePaths();
    }

    public function store_action()
    {
        if (!Request::isPost()) {
            throw new MethodNotAllowedException();
        }

        Config::get()->store('MOSES_INSTITUTES', Request::optionArray('institute_ids'));
        Config::get()->store('MOSES_ROOMS', Request::optionArray('rooms'));
        Config::get()->store('MOSES_REQUESTABLE_ROOMS', Request::optionArray('requestable_rooms'));
        Config::get()->store('MOSES_SUBJECT_ID', Request::option('subject_id'));
        Config::get()->store('MOSES_DEGREE_ID', Request::option('degree_id'));
        Config::get()->store('MOSES_API_URL', Request::get('api_url'));
        Config::get()->store('MOSES_API_TOKEN', Request::get('api_token'));
        Config::get()->store('MOSES_ORGANISATIONSEINHEITEN', Request::optionArray('organisational_units'));
        Config::get()->store('MOSES_LOCATION_ID', Request::option('location_id'));
        Config::get()->store(
            'MOSES_KIOSK_BOOKING_ENABLED',
            Request::int('kiosk_booking_enabled', 0) ? '1' : '0'
        );

        PageLayout::postSuccess(_('Die Einstellungen wurden gespeichert'));

        $this->redirect($this->indexURL());
    }

    private function getTypePaths()
    {
        $token = MosesConnector\AuthToken::findOneBySQL('1 ORDER BY expires DESC');

        $type_files = glob($this->plugin->getPluginPath() . '/lib/Types/*.php');
        $type_classes = array_map(function ($file) {
            return basename($file, '.php');
        }, $type_files);
        $type_paths = array_map(function ($class) use ($token) {
            $path = strtosnakecase($class);
            return PluginEngine::getURL($this->plugin, ['token' => $token->id], $path);
        }, $type_classes);

        return array_combine($type_classes, $type_paths);
    }

    /** User administration **/

    public function users_action()
    {
        Navigation::activateItem('/contents/moses-connector/users');

        $this->users = MosesConnector\User::findBySQL('1 ORDER BY username ASC');

        Sidebar::get()->addWidget(new ActionsWidget())->addLink(
            _('Nutzer anlegen'),
            $this->url_for('admin/user_edit'),
            Icon::create('add'),
            ['data-dialog' => 'size=auto']
        );
    }

    public function user_edit_action(MosesConnector\User $user = null)
    {
    }

    public function user_store_action(MosesConnector\User $user = null)
    {
        $user->username = trim(Request::get('username'));
        $user->password = Request::get('password');
        $user->blocked  = Request::int('blocked', 0);
        $user->store();

        $this->redirect("admin/users#user-{$user->id}");
    }

    public function reset_token_action(MosesConnector\User $user)
    {
        foreach ($user->tokens as $token) {
            $token->delete();
        }

        $this->redirect("admin/users#user-{$user->id}");
    }

    public function user_delete_action(MosesConnector\User $user)
    {
        if (!Request::isPost()) {
            throw new MethodNotAllowedException();
        }

        if ($user->delete()) {
            PageLayout::postSuccess(_('Der Nutzer wurde gelöscht.'));
        } else {
            PageLayout::postError(_('Der Nutzer konnte nicht gelöscht werden.'));
        }

        $this->redirect('admin/users');
    }

    public function import_action()
    {
        Navigation::activateItem('/contents/moses-connector/import');

        $this->isRoot = $GLOBALS['perm']->have_perm('root');
    }

    public function do_import_action()
    {
        if (!Request::isPost()) {
            throw new MethodNotAllowedException();
        }

        $semester_id = Request::option('semester_id');

        $importer = new MosesConnector\Importer(
            MosesConnector\MosesAPI::getInstance(),
            StudiengangTeil::findOneByFach_id(Config::get()->MOSES_SUBJECT_ID)->versionen->first(),
            $semester_id,
            array_filter([
                'fachsemester' => Request::intArray('fachsemester'),
            ])
        );
        $importer->setIncludedMosesIds($this->getMosesIncludeIds());
        $importer->import(Request::getArray('executed_steps') ?: null);

        // TODO: Verbosity
        $messages = [
            [_('%u Gebäude wurden importiert.'), $importer->getImported('buildings')],
            [_('%u Räume wurden importiert.'), $importer->getImported('rooms')],
            [_('%u Termine wurden importiert.'), $importer->getImported('dates')],
            [_('%u Termine wurden gelöscht.'), $importer->getDeleted('dates')],
            [_('%u Basisgruppen wurden importiert.'), $importer->getImported('groups')],
            [_('%u Basisgruppen wurden gelöscht.'), $importer->getDeleted('groups')],
            [_('%u Raumbuchungen wurden erzeugt.'), $importer->getImported('bookings')],
            [_('%u Raumbuchungen wurden gelöscht.'), $importer->getDeleted('bookings')],
            [_('%u Raumanfragen wurden erzeugt.'), $importer->getImported('requests')],
            [_('%u Raumanfragen wurden gelöscht.'), $importer->getDeleted('requests')],
            [_('%u Statusgruppen wurden erzeugt.'), $importer->getImported('statusgroups')],
            [_('%u Statusgruppen wurden gelöscht.'), $importer->getDeleted('statusgroups')],
        ];

        $messages = array_filter($messages, function ($message) {
            return $message[1] > 0;
        });
        $messages = array_map(function ($message) {
            return sprintf($message[0], $message[1]);
        }, $messages);

        PageLayout::postSuccess(_('Erfolgreich importiert.'), $messages);

        $errors = $importer->getErrors();
        if (count($errors) > 0) {
            PageLayout::postError(_('Folgende Fehler sind dabei aufgetreten'), $errors);

            $mail = new MosesConnector\ImportMail(MosesConnector::ADMIN_ROLE);
            $mail->addMessages($messages);
            $mail->addErrors($errors);
            $mail->send(sprintf(
                _('Ergebnisse des Imports von MosesMed am %s um %s für %s'),
                strtotime('%x'),
                strtotime('%X'),
                (string) Semester::find($semester_id)->name
            ), $GLOBALS['user']->getAuthenticatedUser());
        }

        $this->redirect($this->importURL());
    }

    public function import_dates_action(): void
    {
        Navigation::activateItem('/contents/moses-connector/import');

        $semester_id = Request::option('semester_id');

        $api = \MosesConnector\MosesAPI::getInstance();
        $this->moses_semester_id = $api->fetchSemesterByStudipId($semester_id)->id;
        $this->semester = Semester::find($semester_id);
    }

    public function import_dates_sse_action(string $moses_semester_id): void
    {
        $page = Request::int('page', 1);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Cache-Control: no-cache');
        header('Content-Type: text/event-stream');
        header('X-Accel-Buffering: no');

        $api = \MosesConnector\MosesAPI::getInstance();
        $allocations = $api->fetchDateAllocations([
            'semesterId' => $moses_semester_id,
            'pageNumber' => $page,
        ]);

        $user_lookup = function ($id) {
            static $cache = [];
            if (!array_key_exists($id, $cache)) {
                $cache[$id] = User::find($id);
            }
            return $cache[$id];
        };

        $info_sent = false;
        foreach ($allocations as $allocation) {
            if (!$info_sent) {
                $this->printSSEEvent('pageinfo', [
                    'page'  => $api->getLastResponse()['pageNumber'],
                    'total' => $api->getLastResponse()['totalPages'],
                    'size'  => $api->getLastResponse()['pageSize'],
                ]);

                $info_sent = true;
            }

            $user = $user_lookup($allocation->mplStudium->eidFromImport);

            $this->printSSEEvent('allocation', [
                'id' => $user->id,
                'name' => $user->getFullName(),
            ]);

            foreach ($allocation->buchungList as $buchung) {
                $dates = Importer::findDatesByMosesId($buchung['id']);
                foreach ($dates as $date) {
                    if (!CourseMember::exists([$date->range_id, $user->id])) {
                        $seminar = new Seminar($date->course);
                        $seminar->addMember($user->id);

                        $this->printSSEEvent('course', [
                            'id' => $date->range_id,
                            'name' => $date->course->getFullname(),
                        ]);
                    }

                    $group = Importer::findStatusgroupByDateANdMosesId($date, $allocation->mplBasisgruppe->id);
                    if ($group && !StatusgruppeUser::exists([$group->id, $user->id])) {
                        StatusgruppeUser::create([
                            'statusgruppe_id' => $group->id,
                            'user_id' => $user->id,
                        ]);

                        $this->printSSEEvent('group', [
                            'id' => $group->id,
                            'name' => $group->getName(),
                        ]);
                    }
                }
            }

            if (connection_aborted()) {
                break;
            }
        }

        $this->printSSEEvent('finish');

        page_close();
        exit;
    }

    private function printSSEEvent(string $name, array $data = []): void
    {
        echo "event: {$name}\n";
        echo "data: " . json_encode($data) . "\n";
        echo "\n";

        flush();
    }

    private function getMosesIncludeIds(string $index = 'include_moses_ids'): array
    {
        $source = Request::get($index, '');
        $source = trim($source);

        if (!$source) {
            return [];
        }

        $ids = explode("\n", $source);
        $ids = array_map('trim', $ids);
        $ids = array_map('intval', $ids);
        return $ids;
    }

    public function groups_action(): void
    {
        Navigation::activateItem('/contents/moses-connector/basegroups');

        $this->semester_id = Request::option('semester_id') ?: Semester::findCurrent()->id;
        $this->semester = Semester::find($this->semester_id);

        Sidebar::get()
            ->addWidget(new SemesterSelectorWidget($this->groupsURL()))
            ->setSelection($this->semester_id);

        Sidebar::get()
            ->addWidget(new ActionsWidget())
            ->addLink(
                _('Basisgruppe erstellen'),
                $this->edit_groupURL(['semester_id' => $this->semester_id]),
                Icon::create('add')
            )->asDialog('buttons=false');

        $this->groups = BaseGroup::findBySemester_id($this->semester_id);
    }

    public function edit_group_action(BaseGroup $group = null): void
    {
        $this->semester_id = Request::option('semester_id');
    }

    public function store_group_action(BaseGroup $group = null): void
    {
        if (!Request::isPost()) {
            throw new MethodNotAllowedException();
        }

        if ($group->isNew()) {
            $group->semester_id = Request::option('semester_id');
        }

        $group->name = trim(Request::get('name'));
        $group->store();

        $member_ids = Request::optionArray('members');

        BaseGroupMember::deleteBySQL(
            'basegroup_id = ? AND user_id NOT IN (?)',
            [$group->id, $member_ids]
        );

        $member_ids = array_diff(
            $member_ids,
            $group->members->pluck('user_id')
        );

        foreach ($member_ids as $user_id) {
            BaseGroupMember::create([
                'basegroup_id' => $group->id,
                'user_id' => $user_id,
            ]);
        }

        $this->redirect($this->groupsURL(['semester_id' => $group->semester_id]));

    }

    public function delete_group_action(BaseGroup $group): void
    {
        if (!Request::isPost()) {
            throw new MethodNotAllowedException();
        }

        $semester_id = $group->semester_id;

        $group->delete();

        $this->redirect($this->groupsURL(['semester_id' => $semester_id]));
    }

    public function search_users_action()
    {
        $limit = 10;

        $query = "SELECT DISTINCT `user_id`
                  FROM `auth_user_md5`
                  JOIN `user_studiengang` USING (`user_id`)
                  WHERE `fach_id` = ?
                    AND CONCAT(`Nachname`, ', ', `Vorname`, ' ', `Nachname`) LIKE CONCAT('%', ?, '%')
                    AND `user_id` NOT IN (?)
                  LIMIT " . ($limit + 1);
        $user_ids = DBManager::get()->fetchFirst($query, [
            Config::get()->getValue('MOSES_SUBJECT_ID'),
            Request::get('q'),
            array_filter(explode(',', Request::get('excluded', ''))),
        ]);

        $has_more = count($user_ids) > $limit;
        $user_ids = array_slice($user_ids, 0, $limit);

        $result = User::findAndMapMany(
            function (User $user): array {
                return [
                    'id'         => $user->id,
                    'first_name' => $user->vorname,
                    'last_name'  => $user->nachname,
                    'username'   => $user->username,
                    'avatar'     => Avatar::getAvatar($user->id)->getURL(Avatar::NORMAL),
                ];
            },
            $user_ids
        );

        $this->response->add_header('X-Has-More-Results', $has_more ? '1' : '0');
        $this->render_json($result);
    }
}
