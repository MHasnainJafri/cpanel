<?php

namespace MHasnainJafri\Cpanel\Modules\Cpanel;

use MHasnainJafri\Cpanel\Response;

/**
 * Web Apps (UAPI "WebApp", cPanel 138+): containerised Node.js apps deployed from Git or an archive.
 * cPanel recommends this over the older Application Manager (see apps()) on servers that offer it.
 *
 *     $cpanel->webApps()->create('shop', 'https://github.com/acme/shop.git', 'git', ['parent' => 'example.com']);
 *     $cpanel->webApps()->deploy('shop');
 */
class WebApps extends Module
{
    public function isAvailable(): bool
    {
        $response = $this->uapi('WebApp', 'has_feature');

        return $response->successful() && (bool) $response->data();
    }

    public function list(): Response
    {
        return $this->uapi('WebApp', 'list');
    }

    /**
     * Register a new app. The assigned name (it may get a "-N" suffix) is in data('name').
     *
     * @param string              $sourceType "git" or "zip" (an archive already uploaded, path relative to home)
     * @param array<string,mixed> $options    parent (domain), branch, appdir, mode, runtime, ssh_key_name
     */
    public function create(string $name, string $source, string $sourceType = 'git', array $options = []): Response
    {
        return $this->uapi('WebApp', 'stage', ['name' => $name, 'source' => $source, 'source_type' => $sourceType] + $options);
    }

    /**
     * @param array<string,mixed> $settings build_command, startup_command, env_text, domain, mode, runtime_tag...
     */
    public function configure(string $name, array $settings): Response
    {
        return $this->uapi('WebApp', 'configure', ['name' => $name] + $settings);
    }

    public function deploy(string $name): Response
    {
        return $this->uapi('WebApp', 'deploy', ['name' => $name]);
    }

    /**
     * Pull the latest source and deploy again.
     */
    public function redeploy(string $name): Response
    {
        return $this->uapi('WebApp', 'redeploy', ['name' => $name]);
    }

    public function start(string $name): Response
    {
        return $this->uapi('WebApp', 'start', ['name' => $name]);
    }

    public function stop(string $name): Response
    {
        return $this->uapi('WebApp', 'stop', ['name' => $name]);
    }

    public function restart(string $name): Response
    {
        return $this->uapi('WebApp', 'restart', ['name' => $name]);
    }

    /**
     * @param string $type "app" (runtime output) or "build"
     */
    public function logs(string $name, string $type = 'app', int $lines = 200): Response
    {
        return $this->uapi('WebApp', 'fetch_logs', ['name' => $name, 'log_type' => $type, 'lines' => $lines]);
    }

    /**
     * Ask cPanel what is wrong with an app.
     */
    public function diagnose(string $name): Response
    {
        return $this->uapi('WebApp', 'diagnose', ['name' => $name]);
    }

    /**
     * Delete an app. Its directory is kept as "<name>.bak".
     */
    public function delete(string $name, bool $deleteDatabase = false): Response
    {
        return $this->uapi('WebApp', 'delete', ['name' => $name, 'verify' => 1, 'delete_database' => $deleteDatabase ? 1 : 0]);
    }
}
