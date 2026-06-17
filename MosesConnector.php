<?php

require_once __DIR__ . '/bootstrap.php';

class MosesConnector extends StudIPPlugin implements SystemPlugin {
    const ADMIN_ROLE = 'MosesConnector::Admin';
    const NODE_UNDEFINED = '{{MOSESCONNECTOR_NODE_UNDEFINED}}';

    public function __construct()
    {
        parent::__construct();

        NotificationCenter::on('TopicDidCopy', function ($event, $old_id, $new_id) {
            $query = "INSERT IGNORE INTO `moses_topic_history` (`topic_id`, `previous_id`) VALUES (?, ?)";
            DBManager::get()->execute($query, [
                $new_id,
                $old_id,
            ]);
        });

        if ($this->isAdmin()) {
            $navigation = new Navigation(
                _('Moses-Schnittstelle'),
                PluginEngine::getURL($this, [], 'admin/import')
            );
            $navigation->setImage(Icon::create('network'));
            $navigation->setDescription('Import der Daten von MosesMed');
            Navigation::addItem('/contents/moses-connector', $navigation);

            $navigation->addSubNavigation('import', new Navigation(
                _('Import'),
                PluginEngine::getURL($this, [], 'admin/import')
            ));
            $navigation->addSubNavigation('index', new Navigation(
                _('Einstellungen'),
                PluginEngine::getURL($this, [], 'admin/index')
            ));
            $navigation->addSubNavigation('basegroups', new Navigation(
                _('Basisgruppen'),
                PluginEngine::getURL($this, [], 'admin/groups')
            ));
            $navigation->addSubNavigation('users', new Navigation(
                _('Nutzerverwaltung'),
                PluginEngine::getURL($this, [], 'admin/users')
            ));
            $navigation->addSubNavigation('tools', new Navigation(
                _('Tools'),
                PluginEngine::getURL($this, [], 'tools/purge_groups')
            ));
            $navigation->addSubNavigation('test', new Navigation(
                _('Test'),
                PluginEngine::getURL($this, [], 'tools/test')
            ));
            $navigation->addSubNavigation('room_displays', new Navigation(
                _('Raumdisplays'),
                PluginEngine::getURL($this, [], 'tools/room_displays')
            ));
        }
    }

    public function perform($unconsumed)
    {
        $chunks = explode('/', $unconsumed);
        if (!in_array($chunks[0], ['login', 'logout', 'admin', 'tools', 'room_display'])) {
            array_unshift($chunks, 'types');
        }
        $unconsumed = implode('/', $chunks);

        try {
            if (str_starts_with($unconsumed, 'admin/')) {
                $this->addScript('assets/script.js');
                $this->addStylesheet('assets/style.scss');
            }

            parent::perform($unconsumed);
        } catch (AccessDeniedException $e) {
            header('Status: 403 Forbidden');
            die('403 Forbidden');
        } catch (MosesConnector\NotFoundException $e) {
            header('Status: 404 Not found');
            die('404 Not found');
        }
    }

    public function isAdmin(): bool
    {
        $user = User::findCurrent();

        return $user && $user->hasRole(self::ADMIN_ROLE);
    }
}
