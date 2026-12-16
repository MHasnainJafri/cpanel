<?php

namespace MHasnainJafri\Cpanel\Modules\Cpanel;

use MHasnainJafri\Cpanel\Response;

/**
 * Node.js, Python and Ruby applications run by Phusion Passenger (UAPI "PassengerApps").
 */
class Apps extends Module
{
    public function list(): Response
    {
        return $this->uapi('PassengerApps', 'list_applications');
    }

    /**
     * Register an application:
     *
     *     $cpanel->apps()->register('api', 'example.com', '/home/user/api', '/api', ['NODE_ENV' => 'production']);
     *
     * @param array<string,string> $env environment variables
     */
    public function register(string $name, string $domain, string $path, string $baseUri = '/', array $env = [], string $mode = 'production'): Response
    {
        return $this->uapi('PassengerApps', 'register_application', [
            'name' => $name,
            'domain' => $domain,
            'path' => $path,
            'base_uri' => $baseUri,
            'deployment_mode' => $mode,
            'enabled' => 1,
        ] + self::env($env));
    }

    /**
     * @param array<string,mixed>  $changes new_name, domain, path, deployment_mode, enabled
     * @param array<string,string> $env     replaces the environment variables when given
     */
    public function update(string $name, array $changes = [], ?array $env = null): Response
    {
        $params = ['name' => $name] + $changes;

        if ($env !== null) {
            $params['clear_envvars'] = 1;
            $params += self::env($env);
        }

        return $this->uapi('PassengerApps', 'edit_application', $params);
    }

    public function enable(string $name): Response
    {
        return $this->uapi('PassengerApps', 'enable_application', ['name' => $name]);
    }

    public function disable(string $name): Response
    {
        return $this->uapi('PassengerApps', 'disable_application', ['name' => $name]);
    }

    public function unregister(string $name): Response
    {
        return $this->uapi('PassengerApps', 'unregister_application', ['name' => $name]);
    }

    /**
     * Install dependencies (npm, pip or bundler). $type: npm, gem or pip.
     */
    public function installDependencies(string $path, string $type = 'npm'): Response
    {
        return $this->uapi('PassengerApps', 'ensure_deps', ['app_path' => $path, 'type' => $type]);
    }

    /**
     * @param array<string,string> $env
     *
     * @return array<string,string[]>
     */
    private static function env(array $env): array
    {
        if ($env === []) {
            return [];
        }

        return ['envvar_name' => array_keys($env), 'envvar_value' => array_map('strval', array_values($env))];
    }
}
