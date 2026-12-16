<?php

namespace MHasnainJafri\Cpanel;

use MHasnainJafri\Cpanel\Http\Connection;
use MHasnainJafri\Cpanel\Http\Transport;

/**
 * Shared plumbing for the cPanel and WHM clients.
 */
abstract class Client
{
    /** @var Connection|null */
    protected $connection;

    /** @var bool */
    protected $throwOnError = false;

    /** @var array<string,object> */
    private $modules = [];

    /**
     * Throw an ApiException whenever a call fails, instead of returning a failed Response.
     *
     * @return $this
     */
    public function throwOnError(bool $throw = true): self
    {
        $this->throwOnError = $throw;

        return $this;
    }

    /**
     * Swap the HTTP layer, e.g. to use your framework's client or a fake in tests.
     *
     * @return $this
     */
    public function setTransport(Transport $transport): self
    {
        if ($this->connection !== null) {
            $this->connection->setTransport($transport);
        }

        return $this;
    }

    public function connection(): ?Connection
    {
        return $this->connection;
    }

    /**
     * @return array<string,mixed>
     */
    public function __debugInfo()
    {
        return ['connection' => $this->connection ? $this->connection->describe() : null];
    }

    protected function finish(Response $response): Response
    {
        return $this->throwOnError ? $response->throw() : $response;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    protected function module(string $class)
    {
        if (! isset($this->modules[$class])) {
            $this->modules[$class] = new $class($this);
        }

        return $this->modules[$class];
    }

    /**
     * Read a setting from Laravel's config repository when running inside Laravel.
     *
     * @return array<string,mixed>|null
     */
    protected static function laravelConfig(string $key): ?array
    {
        $facade = 'Illuminate\Support\Facades\Config';

        if (! class_exists($facade)) {
            return null;
        }

        try {
            if ($facade::getFacadeRoot() === null) {
                return null;
            }
            $value = $facade::get($key);
        } catch (\Throwable $e) {
            return null;
        }

        return is_array($value) ? $value : null;
    }

    /**
     * Read connection settings from environment variables with the given prefix (CPANEL_ / WHM_).
     *
     * @return array<string,mixed>
     */
    protected static function environment(string $prefix): array
    {
        $map = [
            'host' => ['HOST', 'DOMAIN'],
            'port' => ['PORT'],
            'scheme' => ['PROTOCOL', 'SCHEME'],
            'username' => ['USERNAME', 'USER'],
            'token' => ['API_TOKEN', 'TOKEN'],
            'verify_ssl' => ['VERIFY_SSL'],
            'timeout' => ['TIMEOUT'],
        ];

        $options = [];
        foreach ($map as $option => $names) {
            foreach ($names as $name) {
                $value = self::env($prefix.$name);
                if ($value !== null) {
                    $options[$option] = $value;
                    break;
                }
            }
        }

        return $options;
    }

    private static function env(string $name): ?string
    {
        $value = $_ENV[$name] ?? $_SERVER[$name] ?? getenv($name);

        return ($value === false || $value === null || $value === '') ? null : (string) $value;
    }
}
