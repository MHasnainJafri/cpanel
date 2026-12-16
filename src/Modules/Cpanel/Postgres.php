<?php

namespace MHasnainJafri\Cpanel\Modules\Cpanel;

use MHasnainJafri\Cpanel\Response;

/**
 * PostgreSQL databases and users (UAPI "Postgresql").
 */
class Postgres extends Module
{
    public function databases(): Response
    {
        return $this->uapi('Postgresql', 'list_databases');
    }

    public function createDatabase(string $name): Response
    {
        return $this->uapi('Postgresql', 'create_database', ['name' => $name]);
    }

    public function deleteDatabase(string $name): Response
    {
        return $this->uapi('Postgresql', 'delete_database', ['name' => $name]);
    }

    public function renameDatabase(string $oldName, string $newName): Response
    {
        return $this->uapi('Postgresql', 'rename_database', ['oldname' => $oldName, 'newname' => $newName]);
    }

    public function users(): Response
    {
        return $this->uapi('Postgresql', 'list_users');
    }

    public function createUser(string $name, string $password): Response
    {
        return $this->uapi('Postgresql', 'create_user', ['name' => $name, 'password' => $password]);
    }

    public function deleteUser(string $name): Response
    {
        return $this->uapi('Postgresql', 'delete_user', ['name' => $name]);
    }

    public function changePassword(string $user, string $password): Response
    {
        return $this->uapi('Postgresql', 'set_password', ['user' => $user, 'password' => $password]);
    }

    public function grant(string $user, string $database): Response
    {
        return $this->uapi('Postgresql', 'grant_all_privileges', ['user' => $user, 'database' => $database]);
    }

    public function revoke(string $user, string $database): Response
    {
        return $this->uapi('Postgresql', 'revoke_all_privileges', ['user' => $user, 'database' => $database]);
    }
}
