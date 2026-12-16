<?php

namespace MHasnainJafri\Cpanel\Modules\Cpanel;

use MHasnainJafri\Cpanel\Response;

/**
 * FTP accounts and sessions (UAPI "Ftp").
 */
class Ftp extends Module
{
    public function accounts(bool $withDisk = false): Response
    {
        return $this->uapi('Ftp', $withDisk ? 'list_ftp_with_disk' : 'list_ftp');
    }

    /**
     * Create an FTP account.
     *
     * @param int|string|null $quota megabytes; 0 or "unlimited" for no limit
     * @param string|null     $homeDirectory relative to the account's home, e.g. "public_html/uploads"
     */
    public function create(string $user, string $password, ?string $domain = null, $quota = null, ?string $homeDirectory = null): Response
    {
        [$user, $domain] = self::splitEmail($user, $domain);

        return $this->uapi('Ftp', 'add_ftp', [
            'user' => $user,
            'pass' => $password,
            'domain' => $domain,
            'quota' => $quota,
            'homedir' => $homeDirectory,
        ]);
    }

    /**
     * @param bool $deleteFiles also delete the account's home directory
     */
    public function delete(string $user, ?string $domain = null, bool $deleteFiles = false): Response
    {
        [$user, $domain] = self::splitEmail($user, $domain);

        return $this->uapi('Ftp', 'delete_ftp', ['user' => $user, 'domain' => $domain, 'destroy' => $deleteFiles ? 1 : 0]);
    }

    public function changePassword(string $user, string $password, ?string $domain = null): Response
    {
        [$user, $domain] = self::splitEmail($user, $domain);

        return $this->uapi('Ftp', 'passwd', ['user' => $user, 'pass' => $password, 'domain' => $domain]);
    }

    /**
     * @param int|string $quota megabytes; 0 or "unlimited" for no limit
     */
    public function setQuota(string $user, $quota, ?string $domain = null): Response
    {
        [$user, $domain] = self::splitEmail($user, $domain);

        return $this->uapi('Ftp', 'set_quota', ['user' => $user, 'quota' => $quota, 'domain' => $domain]);
    }

    public function changeHomeDirectory(string $user, string $homeDirectory, ?string $domain = null): Response
    {
        [$user, $domain] = self::splitEmail($user, $domain);

        return $this->uapi('Ftp', 'set_homedir', ['user' => $user, 'homedir' => $homeDirectory, 'domain' => $domain]);
    }

    public function exists(string $user, ?string $domain = null): Response
    {
        [$user, $domain] = self::splitEmail($user, $domain);

        return $this->uapi('Ftp', 'ftp_exists', ['user' => $user, 'domain' => $domain]);
    }

    public function sessions(): Response
    {
        return $this->uapi('Ftp', 'list_sessions');
    }

    public function killSession(string $login): Response
    {
        return $this->uapi('Ftp', 'kill_session', ['login' => $login]);
    }
}
