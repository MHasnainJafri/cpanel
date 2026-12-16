<?php

namespace MHasnainJafri\Cpanel\Modules\Whm;

use MHasnainJafri\Cpanel\Response;

/**
 * Server backups and account restores.
 */
class Backups extends Module
{
    public function config(): Response
    {
        return $this->call('backup_config_get');
    }

    /**
     * @param array<string,mixed> $settings any backup_config_set option
     */
    public function updateConfig(array $settings): Response
    {
        return $this->call('backup_config_set', $settings);
    }

    /**
     * Dates that have backups (restore points).
     */
    public function dates(): Response
    {
        return $this->call('backup_date_list');
    }

    /**
     * Accounts that have a backup on a date (YYYY-MM-DD).
     */
    public function usersOn(string $restorePoint): Response
    {
        return $this->call('backup_user_list', ['restore_point' => $restorePoint]);
    }

    public function destinations(): Response
    {
        return $this->call('backup_destination_list');
    }

    /**
     * Queue an account restore from a restore point and start the queue.
     *
     * @param array<string,mixed> $options mysql, mail_config, subdomains, give_ip, destid
     */
    public function restore(string $user, string $restorePoint, array $options = []): Response
    {
        $queued = $this->call('restore_queue_add_task', ['user' => $user, 'restore_point' => $restorePoint] + $options + [
            'mysql' => 1,
            'mail_config' => 1,
            'subdomains' => 1,
        ]);

        if ($queued->failed()) {
            return $queued;
        }

        return $this->call('restore_queue_activate');
    }

    /**
     * Pending, active, completed and failed restores.
     */
    public function restoreStatus(): Response
    {
        return $this->call('restore_queue_state');
    }
}
