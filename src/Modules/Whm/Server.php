<?php

namespace MHasnainJafri\Cpanel\Modules\Whm;

use MHasnainJafri\Cpanel\Response;

/**
 * Server information, services and settings.
 */
class Server extends Module
{
    /**
     * cPanel & WHM version: data('version').
     */
    public function version(): Response
    {
        return $this->call('version');
    }

    public function hostname(): Response
    {
        return $this->call('gethostname');
    }

    public function setHostname(string $hostname): Response
    {
        return $this->call('sethostname', ['hostname' => $hostname]);
    }

    /**
     * Load averages: data('one'), data('five'), data('fifteen').
     */
    public function loadAverage(): Response
    {
        return $this->call('systemloadavg');
    }

    /**
     * Disk partitions and their usage: data('partition').
     */
    public function diskUsage(): Response
    {
        return $this->call('getdiskusage');
    }

    public function ips(): Response
    {
        return $this->call('listips');
    }

    /**
     * Status of every service, or of one (httpd, mysql, exim, named...).
     */
    public function services(?string $service = null): Response
    {
        return $this->call('servicestatus', ['service' => $service]);
    }

    public function restartService(string $service): Response
    {
        return $this->call('restartservice', ['service' => $service]);
    }

    /**
     * Bandwidth per account for a month (defaults to the current month).
     */
    public function bandwidth(?int $month = null, ?int $year = null, ?string $user = null): Response
    {
        return $this->call('showbw', [
            'month' => $month,
            'year' => $year,
            'search' => $user,
            'searchtype' => $user === null ? null : 'user',
        ]);
    }

    public function tweakSetting(string $key, ?string $module = null): Response
    {
        return $this->call('get_tweaksetting', ['key' => $key, 'module' => $module]);
    }

    /**
     * @param mixed $value
     */
    public function setTweakSetting(string $key, $value, ?string $module = null): Response
    {
        return $this->call('set_tweaksetting', ['key' => $key, 'value' => $value, 'module' => $module]);
    }

    /**
     * PHP versions installed on the server.
     */
    public function phpVersions(): Response
    {
        return $this->call('php_get_installed_versions');
    }

    /**
     * PHP version of every website on the server.
     */
    public function websitePhpVersions(): Response
    {
        return $this->call('php_get_vhost_versions');
    }

    /**
     * How many websites run an end-of-life PHP version.
     */
    public function eolPhpSites(): Response
    {
        return $this->call('eol_php_sites');
    }

    /**
     * Whether a cPanel & WHM update is available.
     */
    public function updateAvailability(): Response
    {
        return $this->call('get_update_availability');
    }

    /**
     * Search the mail delivery log.
     *
     * @param array<string,mixed> $filters success, defer, failure, inprogress, max_results_by_type, plus api.filter.* options
     */
    public function emailDeliveryReport(array $filters = []): Response
    {
        return $this->call('emailtrack_search', $filters);
    }
}
