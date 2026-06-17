<?php
class AssignPluginRoles extends Migration
{
    public function description()
    {
        return 'Weist allen Systemrollen (inkl. Nobody) Zugriff auf Moses-Connector zu';
    }

    public function up()
    {
        $plugin = PluginManager::getInstance()->getPluginInfo('MosesConnector');
        if (!$plugin) {
            return;
        }

        $role_ids = [];
        foreach (RolePersistence::getAllRoles() as $role) {
            if ($role->getSystem() === 'y') {
                $role_ids[] = $role->getRoleid();
            }
        }

        RolePersistence::assignPluginRoles($plugin['id'], $role_ids);

        $admin_role = RolePersistence::getRoleByName(MosesConnector::ADMIN_ROLE);
        if ($admin_role) {
            foreach (User::findBySQL("perms = 'root'") as $user) {
                if (!RolePersistence::isAssignedRole($user->id, MosesConnector::ADMIN_ROLE)) {
                    RolePersistence::assignRole($user->id, $admin_role->getRoleid());
                }
            }
        }

        RolePersistence::expireCaches();
    }

    public function down()
    {
        $plugin = PluginManager::getInstance()->getPluginInfo('MosesConnector');
        if ($plugin) {
            RolePersistence::removePluginRoles($plugin['id']);
        }
    }
}
