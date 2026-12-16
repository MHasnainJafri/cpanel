<?php

namespace MHasnainJafri\Cpanel;

use MHasnainJafri\Cpanel\Http\Connection;
use MHasnainJafri\Cpanel\Http\HttpResponse;
use MHasnainJafri\Cpanel\Modules\Cpanel as Modules;

/**
 * Client for a single cPanel account (UAPI, plus API 2 for the few things UAPI lacks).
 *
 *     $cpanel = new Cpanel([
 *         'host'     => 'example.com',
 *         'username' => 'exampleuser',
 *         'token'    => 'YOUR_API_TOKEN',
 *     ]);
 *
 *     $cpanel->email()->create('hello@example.com', 'S3cure-Pass!');
 *     $cpanel->mysql()->createDatabase('exampleuser_app');
 *
 * Or reach any account through WHM: $whm->asUser('exampleuser')->email()->accounts();
 */
class Cpanel extends Client
{
    public const DEFAULT_PORT = 2083;

    /** @var Whm|null set when this account is reached through WHM */
    private $whm;

    /** @var string|null */
    private $proxyUser;

    /**
     * Create a client.
     *
     *     new Cpanel(['host' => ..., 'username' => ..., 'token' => ...]);   // options array
     *     new Cpanel('example.com', 'TOKEN', 'exampleuser');                // v1 style
     *     new Cpanel();   // Laravel config('cpanel') or CPANEL_* environment variables
     *
     * Options: host, username, token (or password), port (2083), scheme (https),
     * verify_ssl (true), timeout (30), connect_timeout (10), retries (2), transport.
     *
     * @param array<string,mixed>|string|null $host
     */
    public function __construct($host = null, ?string $token = null, ?string $username = null, string $protocol = 'https', int $port = self::DEFAULT_PORT)
    {
        if (is_array($host)) {
            $options = $host;
        } elseif ($host !== null && $host !== '') {
            $options = ['host' => $host, 'token' => $token, 'username' => $username, 'scheme' => $protocol, 'port' => $port];
        } else {
            $options = static::defaultOptions();
        }

        $this->connection = new Connection($options, 'cpanel', self::DEFAULT_PORT);
    }

    /**
     * Static constructor, handy for one-liners.
     *
     * @param array<string,mixed> $options
     *
     * @return static
     */
    public static function make(array $options)
    {
        return new static($options);
    }

    /**
     * A client that runs every call as $user through WHM's uapi_cpanel / cpanel proxy.
     *
     * @return static
     */
    public static function viaWhm(Whm $whm, string $user)
    {
        $client = new static([]);
        $client->connection = null;
        $client->whm = $whm;
        $client->proxyUser = $user;

        return $client;
    }

    /**
     * The cPanel username this client acts as.
     */
    public function username(): string
    {
        return $this->proxyUser ?? ($this->connection ? $this->connection->username() : '');
    }

    // ================================================================= raw calls

    /**
     * Call any UAPI function: uapi('Email', 'list_pops', ['domain' => 'example.com']).
     *
     * @param array<string,mixed> $params
     */
    public function uapi(string $module, string $function, array $params = []): Response
    {
        if ($this->whm !== null) {
            return $this->finish($this->whm->uapiAs((string) $this->proxyUser, $module, $function, $params));
        }

        [$http, $request] = $this->connection->send('POST', sprintf('/execute/%s/%s', rawurlencode($module), rawurlencode($function)), $params);

        return $this->finish(new Response(Response::UAPI, $module.'::'.$function, $http, $request));
    }

    /**
     * Call a legacy cPanel API 2 function. Only use it for features UAPI does not cover.
     *
     * @param array<string,mixed> $params
     */
    public function api2(string $module, string $function, array $params = []): Response
    {
        if ($this->whm !== null) {
            return $this->finish($this->whm->api2As((string) $this->proxyUser, $module, $function, $params));
        }

        $query = [
            'cpanel_jsonapi_user' => $this->connection->username(),
            'cpanel_jsonapi_apiversion' => 2,
            'cpanel_jsonapi_module' => $module,
            'cpanel_jsonapi_func' => $function,
        ] + $params;

        [$http, $request] = $this->connection->send('POST', '/json-api/cpanel', $query);

        return $this->finish(new Response(Response::API2, $module.'::'.$function, $http, $request));
    }

    // ================================================================= feature modules

    public function email(): Modules\Email
    {
        return $this->module(Modules\Email::class);
    }

    public function mysql(): Modules\Mysql
    {
        return $this->module(Modules\Mysql::class);
    }

    /**
     * Alias of mysql().
     */
    public function databases(): Modules\Mysql
    {
        return $this->mysql();
    }

    public function postgres(): Modules\Postgres
    {
        return $this->module(Modules\Postgres::class);
    }

    public function domains(): Modules\Domains
    {
        return $this->module(Modules\Domains::class);
    }

    public function dns(): Modules\Dns
    {
        return $this->module(Modules\Dns::class);
    }

    public function ssl(): Modules\Ssl
    {
        return $this->module(Modules\Ssl::class);
    }

    public function ftp(): Modules\Ftp
    {
        return $this->module(Modules\Ftp::class);
    }

    public function files(): Modules\Files
    {
        return $this->module(Modules\Files::class);
    }

    public function cron(): Modules\Cron
    {
        return $this->module(Modules\Cron::class);
    }

    public function backups(): Modules\Backups
    {
        return $this->module(Modules\Backups::class);
    }

    public function php(): Modules\Php
    {
        return $this->module(Modules\Php::class);
    }

    public function redirects(): Modules\Redirects
    {
        return $this->module(Modules\Redirects::class);
    }

    public function tokens(): Modules\Tokens
    {
        return $this->module(Modules\Tokens::class);
    }

    public function stats(): Modules\Stats
    {
        return $this->module(Modules\Stats::class);
    }

    /**
     * Git Version Control repositories and deployments.
     */
    public function git(): Modules\Git
    {
        return $this->module(Modules\Git::class);
    }

    /**
     * Node.js, Python and Ruby applications (Application Manager / Passenger).
     */
    public function apps(): Modules\Apps
    {
        return $this->module(Modules\Apps::class);
    }

    /**
     * Web Apps: containerised Node.js apps deployed from Git (cPanel 138+).
     */
    public function webApps(): Modules\WebApps
    {
        return $this->module(Modules\WebApps::class);
    }

    /**
     * WordPress sites managed by WP Toolkit.
     */
    public function wordpress(): Modules\WordPress
    {
        return $this->module(Modules\WordPress::class);
    }

    // ================================================================= classic (v1) methods
    //
    // These keep the exact signatures and array return shape of version 1, so existing
    // code keeps working. New code should prefer the modules above, which return Response.

    /**
     * @return array<string,mixed>
     */
    public function getCpanelDiskQuotaInfo()
    {
        return $this->legacy('Quota', 'get_local_quota_info');
    }

    /**
     * @param string $display e.g. "bandwidthusage|diskusage"
     *
     * @return array<string,mixed>
     */
    public function getCpanelStatsBarStats($display)
    {
        return $this->legacy('StatsBar', 'get_stats', ['display' => $display]);
    }

    /**
     * @return array<string,mixed>
     */
    public function createPopEmailAccount($username, $password)
    {
        return $this->legacy('Email', 'add_pop', ['email' => $username, 'password' => $password]);
    }

    /**
     * @return array<string,mixed>
     */
    public function getPopEmailCount()
    {
        return $this->legacy('Email', 'count_pops');
    }

    /**
     * @return array<string,mixed>
     */
    public function deleteHeldMessages($email)
    {
        return $this->legacy('Email', 'delete_held_messages', ['email' => $email]);
    }

    /**
     * @return array<string,mixed>
     */
    public function deletePopEmailAccount($email)
    {
        return $this->legacy('Email', 'delete_pop', ['email' => $email]);
    }

    /**
     * @return array<string,mixed>
     */
    public function dispatchClientSettings($email, $account)
    {
        return $this->legacy('Email', 'dispatch_client_settings', ['to' => $email, 'account' => $account]);
    }

    /**
     * @return array<string,mixed>
     */
    public function editMailboxQuota($email, $domain, $quota)
    {
        return $this->legacy('Email', 'edit_pop_quota', ['email' => $email, 'domain' => $domain, 'quota' => $quota]);
    }

    /**
     * @return array<string,mixed>
     */
    public function createSubDomain($subdomain, $rootdomain, $dir)
    {
        return $this->legacy('SubDomain', 'addsubdomain', [
            'domain' => $subdomain,
            'rootdomain' => $rootdomain,
            'canoff' => 0,
            'dir' => $dir,
            'disallowdot' => 0,
        ]);
    }

    /**
     * @return array<string,mixed>
     */
    public function createDatabase($database_name)
    {
        return $this->legacy('Mysql', 'create_database', ['name' => $database_name]);
    }

    /**
     * @return array<string,mixed>
     */
    public function deleteDatabase($database_name)
    {
        return $this->legacy('Mysql', 'delete_database', ['name' => $database_name]);
    }

    /**
     * @return array<string,mixed>
     */
    public function listDatabases()
    {
        return $this->legacy('Mysql', 'list_databases');
    }

    /**
     * @return array<string,mixed>
     */
    public function createDatabaseUser($username, $password)
    {
        return $this->legacy('Mysql', 'create_user', ['name' => $username, 'password' => $password]);
    }

    /**
     * @return array<string,mixed>
     */
    public function deleteDatabaseUser($username)
    {
        return $this->legacy('Mysql', 'delete_user', ['name' => $username]);
    }

    /**
     * @return array<string,mixed>
     */
    public function setAllPrivilegesOnDatabase($database_user, $database_name)
    {
        return $this->legacy('Mysql', 'set_privileges_on_database', [
            'user' => $database_user,
            'database' => $database_name,
            'privileges' => 'ALL PRIVILEGES',
        ]);
    }

    /**
     * Call any UAPI function and get the v1 array shape back. Prefer uapi() in new code.
     *
     * @param array<string,mixed> $parameters_array
     *
     * @return array<string,mixed>
     */
    public function callUAPI($Module, $function, $parameters_array = [])
    {
        return $this->legacy($Module, $function, (array) $parameters_array);
    }

    /**
     * @param array<string,mixed> $args
     *
     * @return array<string,mixed>
     */
    public function CpanelApi($module, $function, $args = [])
    {
        return $this->legacy($module, $function, (array) $args);
    }

    /**
     * @param array<string,mixed> $params
     *
     * @return array<string,mixed>
     */
    private function legacy(string $module, string $function, array $params = []): array
    {
        $previous = $this->throwOnError;
        $this->throwOnError = false;

        try {
            $response = $this->uapi($module, $function, $params);
        } catch (Exceptions\ConfigurationException $e) {
            $response = new Response(Response::UAPI, $module.'::'.$function, new HttpResponse(0, '', [], $e->getMessage(), -1));
        } finally {
            $this->throwOnError = $previous;
        }

        return $response->toLegacyArray();
    }

    /**
     * @return array<string,mixed>
     */
    protected static function defaultOptions(): array
    {
        $config = static::laravelConfig('cpanel');

        if ($config !== null) {
            unset($config['whm']);

            return $config;
        }

        return static::environment('CPANEL_');
    }
}
