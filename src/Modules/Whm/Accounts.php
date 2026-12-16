<?php

namespace MHasnainJafri\Cpanel\Modules\Whm;

use MHasnainJafri\Cpanel\Response;

/**
 * cPanel accounts: create, list, suspend, change plan, limits, delete.
 */
class Accounts extends Module
{
    /**
     * List accounts. Rows are in data('acct').
     *
     * @param string|null $search     text to look for
     * @param string      $searchType domain, owner, user, ip or package
     */
    public function list(?string $search = null, string $searchType = 'user'): Response
    {
        return $this->call('listaccts', $search === null ? [] : ['search' => $search, 'searchtype' => $searchType]);
    }

    /**
     * Details of one account: data('acct.0').
     */
    public function get(string $user): Response
    {
        return $this->call('accountsummary', ['user' => $user]);
    }

    public function exists(string $user): bool
    {
        return $this->get($user)->successful();
    }

    /**
     * Create an account.
     *
     *     $whm->accounts()->create('acme', 'acme.com', 'S3cure-Pass!', [
     *         'plan'         => 'starter',
     *         'contactemail' => 'owner@acme.com',
     *     ]);
     *
     * @param array<string,mixed> $options any createacct option: plan, contactemail, quota, bwlimit,
     *                                     maxpop, maxsql, hasshell, ip, owner, language...
     */
    public function create(string $username, string $domain, string $password, array $options = []): Response
    {
        return $this->call('createacct', ['username' => $username, 'domain' => $domain, 'password' => $password] + $options);
    }

    /**
     * Delete an account and all its data. This cannot be undone.
     */
    public function delete(string $user, bool $keepDns = false): Response
    {
        return $this->call('removeacct', ['username' => $user, 'keepdns' => $keepDns ? 1 : 0]);
    }

    public function suspend(string $user, ?string $reason = null, bool $preventResellerUnsuspend = false): Response
    {
        return $this->call('suspendacct', ['user' => $user, 'reason' => $reason, 'disallowun' => $preventResellerUnsuspend ? 1 : null]);
    }

    public function unsuspend(string $user): Response
    {
        return $this->call('unsuspendacct', ['user' => $user]);
    }

    /**
     * Suspended accounts: data('account').
     */
    public function suspended(): Response
    {
        return $this->call('listsuspended');
    }

    public function changePassword(string $user, string $password, bool $updateDatabasePasswords = false): Response
    {
        return $this->call('passwd', ['user' => $user, 'password' => $password, 'db_pass_update' => $updateDatabasePasswords ? 1 : null]);
    }

    /**
     * Move an account to another hosting plan (package).
     */
    public function changePlan(string $user, string $plan): Response
    {
        return $this->call('changepackage', ['user' => $user, 'pkg' => $plan]);
    }

    /**
     * Change account settings. Use WHM's names, e.g. ['contactemail' => ..., 'MAXPOP' => 50, 'newuser' => 'acme2'].
     *
     * @param array<string,mixed> $settings
     */
    public function modify(string $user, array $settings): Response
    {
        return $this->call('modifyacct', ['user' => $user] + $settings);
    }

    /**
     * @param int|string $megabytes 0 or "unlimited" for no limit
     */
    public function setDiskQuota(string $user, $megabytes): Response
    {
        return $this->call('editquota', ['user' => $user, 'quota' => $megabytes]);
    }

    /**
     * @param int|string $megabytes 0 or "unlimited" for no limit
     */
    public function setBandwidthLimit(string $user, $megabytes): Response
    {
        return $this->call('limitbw', ['user' => $user, 'bwlimit' => $megabytes]);
    }

    /**
     * Change the document root of an account's primary domain (cPanel 138+).
     */
    public function setDocumentRoot(string $user, string $documentRoot): Response
    {
        return $this->call('set_primary_domain_docroot', ['username' => $user, 'docroot' => $documentRoot]);
    }

    /**
     * A one-click login URL for the account's cPanel, or null on failure.
     */
    public function loginUrl(string $user): ?string
    {
        return $this->whm->loginUrl($user);
    }

    /**
     * Disk usage of every account.
     */
    public function diskUsage(): Response
    {
        return $this->call('get_disk_usage');
    }

    /**
     * Which account owns a domain: data('user').
     */
    public function ownerOf(string $domain): Response
    {
        return $this->call('getdomainowner', ['domain' => $domain]);
    }

    /**
     * Check whether a username is free and valid before creating an account.
     */
    public function isUsernameAvailable(string $user): bool
    {
        return $this->call('verify_new_username', ['user' => $user])->successful();
    }

    /**
     * Mailboxes of an account.
     */
    public function emailAccounts(string $user): Response
    {
        return $this->call('list_pops_for', ['user' => $user]);
    }

    /**
     * MySQL databases and users of an account.
     */
    public function databases(string $user): Response
    {
        return $this->call('list_mysql_databases_and_users', ['user' => $user]);
    }

    /**
     * Configuration of a domain (document root, owner, IP...).
     */
    public function domainInfo(string $domain): Response
    {
        return $this->call('domainuserdata', ['domain' => $domain]);
    }
}
