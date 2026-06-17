<?php
final class AddAdminRole extends Migration
{
    public function __construct($verbose = false)
    {
        parent::__construct($verbose);

        require_once __DIR__ . '/../MosesConnector.php';
    }

    protected function up()
    {
        // Setup role
        $role = new Role();
        $role->setRolename(MosesConnector::ADMIN_ROLE);
        $role_id = RolePersistence::saveRole($role);

        $query = "INSERT IGNORE INTO `roles_studipperms` (`roleid`, `permname`)
                      VALUES (:role_id, :status)";
        DBManager::get()->execute($query, [
            ':role_id' => $role_id,
            ':status'  => 'root',
        ]);

        RolePersistence::expireCaches();
    }

    protected function down()
    {
        // Remove role
        $roles = RolePersistence::getAllRoles();
        foreach ($roles as $role) {
            if ($role->getRoleName() !== MosesConnector::ADMIN_ROLE) {
                continue;
            }

            RolePersistence::deleteRole($role);
        }

    }
}
