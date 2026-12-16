<?php

namespace MHasnainJafri\Cpanel;

use MHasnainJafri\Cpanel\Http\Connection;
use MHasnainJafri\Cpanel\Modules\Whm as Modules;

/**
 * Client for WHM API 1 (root or reseller).
 *
 *     $whm = new Whm([
 *         'host'     => 'server.example.com',
 *         'username' => 'root',
 *         'token'    => 'YOUR_WHM_API_TOKEN',
 *     ]);
 *
 *     $whm->accounts()->create('newuser', 'newsite.com', 'S3cure-Pass!', ['plan' => 'starter']);
 *     $whm->asUser('newuser')->email()->create('hello@newsite.com', 'Another-Pass1');
 */
class Whm extends Client
{
    public const DEFAULT_PORT = 2087;

    /**
     *     new Whm(['host' => ..., 'username' => 'root', 'token' => ...]);
     *     new Whm('server.example.com', 'TOKEN', 'root');
     *     new Whm();   // Laravel config('cpanel.whm') or WHM_* environment variables
     *
     * Options: host, username (root), token (or password), port (2087), scheme (https),
     * verify_ssl (true), timeout (30), connect_timeout (10), retries (2), transport.
     *
     * @param array<string,mixed>|string|null $host
     */
    public function __construct($host = null, ?string $token = null, string $username = 'root', string $protocol = 'https', int $port = self::DEFAULT_PORT)
    {
        if (is_array($host)) {
            $options = $host;
        } elseif ($host !== null && $host !== '') {
            $options = ['host' => $host, 'token' => $token, 'username' => $username, 'scheme' => $protocol, 'port' => $port];
        } else {
            $options = static::defaultOptions();
        }

        $options += ['username' => 'root'];

        $this->connection = new Connection($options, 'whm', self::DEFAULT_PORT);
    }

    /**
     * @param array<string,mixed> $options
     *
     * @return static
     */
    public static function make(array $options)
    {
        return new static($options);
    }

    // ================================================================= raw calls

    /**
     * Call any WHM API 1 function: call('listaccts', ['search' => 'bob', 'searchtype' => 'user']).
     *
     * @param array<string,mixed> $params
     */
    public function call(string $function, array $params = []): Response
    {
        [$http, $request] = $this->connection->send('POST', '/json-api/'.rawurlencode($function), ['api.version' => 1] + $params);

        return $this->finish(new Response(Response::WHM, $function, $http, $request));
    }

    /**
     * Run several WHM API 1 functions in one request:
     *
     *     $whm->batch([
     *         ['suspendacct', ['user' => 'bob', 'reason' => 'Unpaid']],
     *         ['suspendacct', ['user' => 'amy', 'reason' => 'Unpaid']],
     *     ]);
     *
     * Each item of data('result') is one function's own response (metadata + data).
     *
     * @param array<int,array{0:string,1?:array<string,mixed>}> $calls
     */
    public function batch(array $calls, bool $stopOnError = false): Response
    {
        $commands = [];

        foreach ($calls as $call) {
            $function = (string) $call[0];
            $fields = \MHasnainJafri\Cpanel\Http\Query::fields($call[1] ?? []);
            $commands[] = $fields === [] ? $function : $function.'?'.\MHasnainJafri\Cpanel\Http\Query::build($fields);
        }

        return $this->call('batch', ['command' => $commands, 'abort_on_error' => $stopOnError ? 1 : 0]);
    }

    /**
     * Run a cPanel UAPI function as a cPanel user (WHM API 1 "uapi_cpanel").
     *
     * @param array<string,mixed> $params
     */
    public function uapiAs(string $user, string $module, string $function, array $params = []): Response
    {
        $query = [
            'api.version' => 1,
            'cpanel.user' => $user,
            'cpanel.module' => $module,
            'cpanel.function' => $function,
        ] + $params;

        [$http, $request] = $this->connection->send('POST', '/json-api/uapi_cpanel', $query);

        $endpoint = $module.'::'.$function;
        $wrapper = new Response(Response::WHM, $endpoint, $http, $request);
        $uapi = $wrapper->data('uapi');

        // The UAPI result is nested at data.uapi; if WHM itself refused the call, report that instead.
        if (! is_array($uapi)) {
            return $this->finish($wrapper);
        }

        return $this->finish(new Response(Response::UAPI, $endpoint, $http, $request, $uapi));
    }

    /**
     * Run a legacy cPanel API 2 function as a cPanel user.
     *
     * @param array<string,mixed> $params
     */
    public function api2As(string $user, string $module, string $function, array $params = []): Response
    {
        $query = [
            'cpanel_jsonapi_user' => $user,
            'cpanel_jsonapi_apiversion' => 2,
            'cpanel_jsonapi_module' => $module,
            'cpanel_jsonapi_func' => $function,
        ] + $params;

        [$http, $request] = $this->connection->send('POST', '/json-api/cpanel', $query);

        return $this->finish(new Response(Response::API2, $module.'::'.$function, $http, $request));
    }

    /**
     * A full cPanel client for one account, authenticated with this WHM token.
     */
    public function asUser(string $user): Cpanel
    {
        $client = Cpanel::viaWhm($this, $user);

        return $this->throwOnError ? $client->throwOnError() : $client;
    }

    /**
     * Alias of asUser().
     */
    public function cpanel(string $user): Cpanel
    {
        return $this->asUser($user);
    }

    // ================================================================= feature modules

    public function accounts(): Modules\Accounts
    {
        return $this->module(Modules\Accounts::class);
    }

    public function packages(): Modules\Packages
    {
        return $this->module(Modules\Packages::class);
    }

    public function resellers(): Modules\Resellers
    {
        return $this->module(Modules\Resellers::class);
    }

    public function dns(): Modules\Dns
    {
        return $this->module(Modules\Dns::class);
    }

    public function ssl(): Modules\Ssl
    {
        return $this->module(Modules\Ssl::class);
    }

    public function server(): Modules\Server
    {
        return $this->module(Modules\Server::class);
    }

    public function backups(): Modules\Backups
    {
        return $this->module(Modules\Backups::class);
    }

    public function sessions(): Modules\Sessions
    {
        return $this->module(Modules\Sessions::class);
    }

    public function tokens(): Modules\Tokens
    {
        return $this->module(Modules\Tokens::class);
    }

    /**
     * One-click login URL for a user's cPanel (or webmail / WHM). Returns null on failure.
     *
     * @param string $service cpaneld, webmaild or whostmgrd
     */
    public function loginUrl(string $user, string $service = 'cpaneld'): ?string
    {
        $url = $this->sessions()->create($user, $service)->data('url');

        return is_string($url) ? $url : null;
    }

    /**
     * @return array<string,mixed>
     */
    protected static function defaultOptions(): array
    {
        $config = static::laravelConfig('cpanel');

        if ($config !== null && isset($config['whm']) && is_array($config['whm'])) {
            return $config['whm'];
        }

        return static::environment('WHM_');
    }
}
