<?php

namespace MHasnainJafri\Cpanel\Modules\Cpanel;

use MHasnainJafri\Cpanel\Response;

/**
 * Disk, bandwidth and resource usage, and account information.
 */
class Stats extends Module
{
    /**
     * Usage of every resource (disk, bandwidth, mailboxes, databases...) against its limit.
     */
    public function usage(): Response
    {
        return $this->uapi('ResourceUsage', 'get_usages');
    }

    public function diskQuota(): Response
    {
        return $this->uapi('Quota', 'get_quota_info');
    }

    /**
     * Sidebar statistics, e.g. statsBar('diskusage|bandwidthusage|emailaccounts').
     *
     * @param string|string[] $display
     */
    public function statsBar($display = 'diskusage|bandwidthusage'): Response
    {
        return $this->uapi('StatsBar', 'get_stats', ['display' => implode('|', (array) $display)]);
    }

    public function bandwidth(): Response
    {
        return $this->uapi('Stats', 'get_bandwidth');
    }

    /**
     * Recent web server errors for a domain.
     */
    public function errors(string $domain, int $maxLines = 300): Response
    {
        return $this->uapi('Stats', 'get_site_errors', ['domain' => $domain, 'maxlines' => $maxLines]);
    }

    /**
     * Account settings: plan, contact email, home directory, limits...
     */
    public function account(): Response
    {
        return $this->uapi('Variables', 'get_user_information');
    }

    public function server(): Response
    {
        return $this->uapi('Variables', 'get_server_information');
    }
}
