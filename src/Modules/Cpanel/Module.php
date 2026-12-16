<?php

namespace MHasnainJafri\Cpanel\Modules\Cpanel;

use MHasnainJafri\Cpanel\Cpanel;
use MHasnainJafri\Cpanel\Response;

/**
 * Base class for the cPanel feature modules ($cpanel->email(), $cpanel->mysql()...).
 */
abstract class Module
{
    /** @var Cpanel */
    protected $cpanel;

    public function __construct(Cpanel $cpanel)
    {
        $this->cpanel = $cpanel;
    }

    /**
     * @param array<string,mixed> $params
     */
    protected function uapi(string $module, string $function, array $params = []): Response
    {
        return $this->cpanel->uapi($module, $function, $params);
    }

    /**
     * @param array<string,mixed> $params
     */
    protected function api2(string $module, string $function, array $params = []): Response
    {
        return $this->cpanel->api2($module, $function, $params);
    }

    /**
     * Call a modern UAPI function; on servers too old to know it, run the API 2 equivalent instead.
     *
     * @param array<string,mixed> $params
     */
    protected function uapiOrApi2(string $module, string $function, array $params = [], ?string $api2Module = null, ?string $api2Function = null): Response
    {
        $response = $this->uapi($module, $function, $params);

        if ($response->failed() && self::isUnknownFunction($response)) {
            return $this->api2($api2Module ?? $module, $api2Function ?? $function, $params);
        }

        return $response;
    }

    protected static function isUnknownFunction(Response $response): bool
    {
        if ($response->httpStatus() === 404) {
            return true;
        }

        foreach ($response->errors() as $error) {
            if (preg_match('/failed to load module|could not find function|unknown (module|function)|no such (module|function)/i', $error)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Split "user@example.com" into ["user", "example.com"]. A bare local part keeps a null domain.
     *
     * @return array{0:string,1:string|null}
     */
    protected static function splitEmail(string $email, ?string $domain = null): array
    {
        if ($domain === null && strpos($email, '@') !== false) {
            [$local, $domain] = explode('@', $email, 2);

            return [$local, $domain];
        }

        return [$email, $domain];
    }
}
