<?php

namespace MHasnainJafri\Cpanel\Modules\Cpanel;

use MHasnainJafri\Cpanel\Response;

/**
 * MySQL / MariaDB databases, users and privileges (UAPI "Mysql").
 *
 * Names usually need the account prefix, e.g. "exampleuser_app".
 */
class Mysql extends Module
{
    public function databases(): Response
    {
        return $this->uapi('Mysql', 'list_databases');
    }

    public function createDatabase(string $name): Response
    {
        return $this->uapi('Mysql', 'create_database', ['name' => $name]);
    }

    public function deleteDatabase(string $name): Response
    {
        return $this->uapi('Mysql', 'delete_database', ['name' => $name]);
    }

    public function renameDatabase(string $oldName, string $newName): Response
    {
        return $this->uapi('Mysql', 'rename_database', ['oldname' => $oldName, 'newname' => $newName]);
    }

    public function checkDatabase(string $name): Response
    {
        return $this->uapi('Mysql', 'check_database', ['name' => $name]);
    }

    public function repairDatabase(string $name): Response
    {
        return $this->uapi('Mysql', 'repair_database', ['name' => $name]);
    }

    public function users(): Response
    {
        return $this->uapi('Mysql', 'list_users');
    }

    public function createUser(string $name, string $password): Response
    {
        return $this->uapi('Mysql', 'create_user', ['name' => $name, 'password' => $password]);
    }

    public function deleteUser(string $name): Response
    {
        return $this->uapi('Mysql', 'delete_user', ['name' => $name]);
    }

    public function renameUser(string $oldName, string $newName): Response
    {
        return $this->uapi('Mysql', 'rename_user', ['oldname' => $oldName, 'newname' => $newName]);
    }

    public function changePassword(string $user, string $password): Response
    {
        return $this->uapi('Mysql', 'set_password', ['user' => $user, 'password' => $password]);
    }

    /**
     * Grant privileges. Pass "ALL PRIVILEGES" (default) or a list like ['SELECT', 'INSERT'].
     *
     * @param string|string[] $privileges
     */
    public function grant(string $user, string $database, $privileges = 'ALL PRIVILEGES'): Response
    {
        return $this->uapi('Mysql', 'set_privileges_on_database', [
            'user' => $user,
            'database' => $database,
            'privileges' => is_array($privileges) ? implode(',', $privileges) : $privileges,
        ]);
    }

    public function revoke(string $user, string $database): Response
    {
        return $this->uapi('Mysql', 'revoke_access_to_database', ['user' => $user, 'database' => $database]);
    }

    public function privileges(string $user, string $database): Response
    {
        return $this->uapi('Mysql', 'get_privileges_on_database', ['user' => $user, 'database' => $database]);
    }

    /**
     * Create a database, a user and grant the user full access, in one go.
     * Stops at the first failure and returns that response.
     */
    public function createDatabaseWithUser(string $database, string $user, string $password): Response
    {
        foreach ([
            function () use ($database) { return $this->createDatabase($database); },
            function () use ($user, $password) { return $this->createUser($user, $password); },
            function () use ($user, $database) { return $this->grant($user, $database); },
        ] as $step) {
            $response = $step();
            if ($response->failed()) {
                return $response;
            }
        }

        return $response;
    }

    /**
     * Hosts allowed to connect remotely ("Remote MySQL").
     */
    public function remoteHosts(): Response
    {
        return $this->uapi('Mysql', 'get_host_notes');
    }

    public function addRemoteHost(string $host): Response
    {
        return $this->uapi('Mysql', 'add_host', ['host' => $host]);
    }

    public function deleteRemoteHost(string $host): Response
    {
        return $this->uapi('Mysql', 'delete_host', ['host' => $host]);
    }

    public function serverInfo(): Response
    {
        return $this->uapi('Mysql', 'get_server_information');
    }

    public function restrictions(): Response
    {
        return $this->uapi('Mysql', 'get_restrictions');
    }
}
