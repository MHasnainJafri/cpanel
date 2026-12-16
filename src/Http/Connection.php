<?php

namespace MHasnainJafri\Cpanel\Http;

use MHasnainJafri\Cpanel\Exceptions\ConfigurationException;

/**
 * Where and how to reach a server: host, port, credentials, TLS and retry settings.
 */
final class Connection
{
    /** cURL errors that mean the request never reached the server, so retrying is safe. */
    private const RETRYABLE_ERRORS = [5, 6, 7]; // couldn't resolve proxy / host, couldn't connect

    /** @var array<string,mixed> */
    private $options;

    /** @var string "cpanel" or "whm": the Authorization scheme used with API tokens */
    private $tokenScheme;

    /** @var Transport */
    private $transport;

    /**
     * @param array<string,mixed> $options
     */
    public function __construct(array $options, string $tokenScheme, int $defaultPort)
    {
        $this->options = self::normalize($options, $defaultPort);
        $this->tokenScheme = $tokenScheme;
        $this->transport = $options['transport'] ?? new CurlTransport();
    }

    /**
     * Accepts friendly aliases (domain/host, api_token/token, protocol/scheme...) and
     * full URLs such as "https://server.example.com:2087".
     *
     * @param array<string,mixed> $options
     *
     * @return array<string,mixed>
     */
    public static function normalize(array $options, int $defaultPort): array
    {
        $host = (string) ($options['host'] ?? $options['domain'] ?? $options['hostname'] ?? '');
        $scheme = (string) ($options['scheme'] ?? $options['protocol'] ?? 'https');
        $port = $options['port'] ?? null;

        if (strpos($host, '://') !== false) {
            $parts = parse_url($host);
            $scheme = $parts['scheme'] ?? $scheme;
            $port = $parts['port'] ?? $port;
            $host = $parts['host'] ?? '';
        } elseif (preg_match('/^([^:\/]+):(\d+)$/', $host, $match)) {
            $host = $match[1];
            $port = $port ?? (int) $match[2];
        }

        return [
            'host' => rtrim($host, '/'),
            'scheme' => strtolower($scheme) === 'http' ? 'http' : 'https',
            'port' => ($port === null || $port === '') ? $defaultPort : (int) $port,
            'username' => (string) ($options['username'] ?? $options['user'] ?? ''),
            'token' => (string) ($options['token'] ?? $options['api_token'] ?? ''),
            'password' => (string) ($options['password'] ?? ''),
            'verify_ssl' => self::bool($options['verify_ssl'] ?? true),
            'timeout' => (int) ($options['timeout'] ?? 30),
            'connect_timeout' => (int) ($options['connect_timeout'] ?? 10),
            'retries' => max(0, (int) ($options['retries'] ?? 2)),
            'retry_delay' => max(0, (int) ($options['retry_delay'] ?? 300)),
        ];
    }

    /**
     * Send a request to a path such as "/execute/Email/list_pops".
     *
     * @param array<string,mixed> $params
     *
     * @return array{0:HttpResponse,1:array<string,mixed>} the response and a description of the request
     */
    public function send(string $method, string $path, array $params): array
    {
        $this->assertConfigured();

        $url = $this->baseUrl().$path;
        $fields = Query::fields($params);
        $headers = [
            'Authorization' => $this->authorization(),
            'Accept' => 'application/json',
            'Cache-Control' => 'no-cache',
        ];
        $options = [
            'timeout' => $this->options['timeout'],
            'connect_timeout' => $this->options['connect_timeout'],
            'verify_ssl' => $this->options['verify_ssl'],
        ];

        $attempt = 0;
        do {
            $response = $this->transport->send($method, $url, $headers, $fields, $options);

            $retry = $response->hasTransportError()
                && in_array($response->errorCode(), self::RETRYABLE_ERRORS, true)
                && $attempt < $this->options['retries'];

            if ($retry) {
                usleep($this->options['retry_delay'] * 1000 * (2 ** $attempt));
            }
            $attempt++;
        } while ($retry);

        return [$response, [
            'method' => strtoupper($method),
            'url' => $url,
            'attempts' => $attempt,
            'auth' => $this->options['token'] !== '' ? 'token' : 'password',
        ]];
    }

    public function baseUrl(): string
    {
        return sprintf('%s://%s:%d', $this->options['scheme'], $this->options['host'], $this->options['port']);
    }

    public function host(): string
    {
        return $this->options['host'];
    }

    public function username(): string
    {
        return $this->options['username'];
    }

    public function transport(): Transport
    {
        return $this->transport;
    }

    public function setTransport(Transport $transport): void
    {
        $this->transport = $transport;
    }

    /**
     * Settings without credentials, safe to log or dump.
     *
     * @return array<string,mixed>
     */
    public function describe(): array
    {
        $safe = $this->options;
        $safe['token'] = $safe['token'] === '' ? '' : '********';
        $safe['password'] = $safe['password'] === '' ? '' : '********';

        return $safe;
    }

    /**
     * @return array<string,mixed>
     */
    public function __debugInfo()
    {
        return $this->describe();
    }

    private function authorization(): string
    {
        if ($this->options['token'] !== '') {
            return sprintf('%s %s:%s', $this->tokenScheme, $this->options['username'], $this->options['token']);
        }

        return 'Basic '.base64_encode($this->options['username'].':'.$this->options['password']);
    }

    private function assertConfigured(): void
    {
        $missing = [];

        if ($this->options['host'] === '') {
            $missing[] = 'host';
        }
        if ($this->options['username'] === '') {
            $missing[] = 'username';
        }
        if ($this->options['token'] === '' && $this->options['password'] === '') {
            $missing[] = 'API token (or password)';
        }

        if ($missing !== []) {
            throw new ConfigurationException(sprintf(
                'The %s connection is missing: %s. Pass them to the constructor or set them in your environment.',
                $this->tokenScheme === 'whm' ? 'WHM' : 'cPanel',
                implode(', ', $missing)
            ));
        }
    }

    /**
     * @param mixed $value
     */
    private static function bool($value): bool
    {
        if (is_string($value)) {
            return ! in_array(strtolower(trim($value)), ['0', 'false', 'off', 'no', ''], true);
        }

        return (bool) $value;
    }
}
