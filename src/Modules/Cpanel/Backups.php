<?php

namespace MHasnainJafri\Cpanel\Modules\Cpanel;

use MHasnainJafri\Cpanel\Response;

/**
 * Full-account backups (UAPI "Backup") and per-website backups (UAPI "WebsiteBackup").
 */
class Backups extends Module
{
    /**
     * Backup files in the account's home directory.
     */
    public function list(): Response
    {
        return $this->uapi('Backup', 'list_backups');
    }

    /**
     * Start a full account backup into the home directory. Runs in the background.
     *
     * @param string|null $notifyEmail where to send the "backup finished" email
     */
    public function createFull(?string $notifyEmail = null): Response
    {
        return $this->uapi('Backup', 'fullbackup_to_homedir', ['email' => $notifyEmail]);
    }

    /**
     * Start a full account backup and upload it to an FTP/SFTP server.
     *
     * @param array<string,mixed> $options port, directory, email, variant ("active" or "passive")
     */
    public function createFullToFtp(string $host, string $username, string $password, array $options = []): Response
    {
        return $this->uapi('Backup', 'fullbackup_to_ftp', ['host' => $host, 'username' => $username, 'password' => $password] + $options);
    }

    // ------------------------------------------------------------- website backups (newer cPanel versions)

    public function websiteBackups(string $domain): Response
    {
        return $this->uapi('WebsiteBackup', 'list_backups', ['domain' => $domain]);
    }

    /**
     * Back up one website's files (and optionally a database).
     */
    public function createWebsiteBackup(string $domain, ?string $database = null, ?string $notifyEmail = null): Response
    {
        return $this->uapi('WebsiteBackup', 'create_backup', ['domain' => $domain, 'database' => $database, 'email' => $notifyEmail]);
    }

    public function restoreWebsiteBackup(string $domain, string $backupId, bool $restoreDatabases = true): Response
    {
        return $this->uapi('WebsiteBackup', 'restore_backup', ['domain' => $domain, 'id' => $backupId, 'restore_databases' => $restoreDatabases ? 1 : 0]);
    }

    public function websiteBackupStatus(string $operationId): Response
    {
        return $this->uapi('WebsiteBackup', 'operation_status', ['operationId' => $operationId]);
    }
}
