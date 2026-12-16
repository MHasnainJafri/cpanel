<?php

namespace MHasnainJafri\Cpanel\Modules\Cpanel;

use MHasnainJafri\Cpanel\Response;

/**
 * WordPress sites managed by WP Toolkit (UAPI "WPX", cPanel 132+ with WP Toolkit installed).
 */
class WordPress extends Module
{
    public function sites(): Response
    {
        return $this->uapi('WPX', 'list_websites');
    }

    public function site(string $id): Response
    {
        return $this->uapi('WPX', 'get_website', ['id' => $id]);
    }

    /**
     * Install WordPress on a domain. Runs in the background; poll taskStatus() with data('task_id').
     */
    public function install(string $domain, ?string $title = null): Response
    {
        return $this->uapi('WPX', 'create_website', ['domain' => $domain, 'title' => $title]);
    }

    /**
     * Copy an existing WordPress site from another server into $domain.
     */
    public function import(string $domain, string $sourceUrl, string $sourceUser, string $sourcePassword, bool $overwrite = false): Response
    {
        return $this->uapi('WPX', 'import_website', [
            'domain' => $domain,
            'source_url' => $sourceUrl,
            'source_user' => $sourceUser,
            'source_password' => $sourcePassword,
            'overwrite' => $overwrite ? 1 : 0,
        ]);
    }

    /**
     * A single-use login URL for the site's admin dashboard: data('url').
     */
    public function loginUrl(string $id): Response
    {
        return $this->uapi('WPX', 'get_credentials', ['id' => $id]);
    }

    public function changeAdminPassword(string $id, string $password, ?string $login = null): Response
    {
        return $this->uapi('WPX', 'change_admin_password', ['id' => $id, 'password' => $password, 'login' => $login]);
    }

    public function taskStatus(string $taskId): Response
    {
        return $this->uapi('WPX', 'get_task_status', ['task_id' => $taskId]);
    }

    /**
     * Delete a WordPress installation and its files permanently.
     */
    public function delete(string $id): Response
    {
        return $this->uapi('WPX', 'remove_installation', ['id' => $id]);
    }
}
