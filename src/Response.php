<?php

namespace MHasnainJafri\Cpanel;

use MHasnainJafri\Cpanel\Exceptions\ApiException;
use MHasnainJafri\Cpanel\Http\HttpResponse;

/**
 * One normalised result, whatever API produced it (cPanel UAPI, cPanel API 2 or WHM API 1).
 *
 *     $response = $cpanel->email()->accounts();
 *
 *     $response->successful();      // true / false
 *     $response->data();            // the payload, as arrays
 *     $response->data('0.email');   // dot notation into the payload
 *     $response->errors();          // string[]
 *     $response->throw();           // ApiException on failure, $this otherwise
 *
 *     foreach ($response as $row) { ... }   // iterate the payload
 *     $response['0']['email'];              // array access into the payload
 *
 * @implements \ArrayAccess<array-key,mixed>
 * @implements \IteratorAggregate<array-key,mixed>
 */
class Response implements \ArrayAccess, \Countable, \IteratorAggregate, \JsonSerializable
{
    public const UAPI = 'uapi';
    public const API2 = 'api2';
    public const WHM = 'whm';

    /** @var string */
    private $api;

    /** @var string */
    private $endpoint;

    /** @var HttpResponse */
    private $http;

    /** @var array<string,mixed> */
    private $request;

    /** @var array<mixed>|null */
    private $json;

    /** @var bool */
    private $successful = false;

    /** @var mixed */
    private $data;

    /** @var string[] */
    private $errors = [];

    /** @var string[] */
    private $messages = [];

    /** @var string[] */
    private $warnings = [];

    /** @var array<mixed> */
    private $metadata = [];

    /**
     * @param array<string,mixed> $request method and url of the call (never credentials)
     * @param array<mixed>|null   $json    already decoded body, when the caller unwrapped it
     */
    public function __construct(string $api, string $endpoint, HttpResponse $http, array $request = [], ?array $json = null)
    {
        $this->api = $api;
        $this->endpoint = $endpoint;
        $this->http = $http;
        $this->request = $request;

        $this->interpret($json);
    }

    // ---------------------------------------------------------------- status

    public function successful(): bool
    {
        return $this->successful;
    }

    /**
     * Alias of successful().
     */
    public function ok(): bool
    {
        return $this->successful;
    }

    public function failed(): bool
    {
        return ! $this->successful;
    }

    /**
     * Throw an ApiException if the call failed, otherwise return the response for chaining.
     *
     * @return $this
     */
    public function throw(): self
    {
        if ($this->failed()) {
            throw new ApiException($this);
        }

        return $this;
    }

    /**
     * Run a callback when the call failed.
     *
     * @return $this
     */
    public function onError(callable $callback): self
    {
        if ($this->failed()) {
            $callback($this);
        }

        return $this;
    }

    // ---------------------------------------------------------------- payload

    /**
     * The payload. Pass a dot-notation key to reach into it, e.g. data('0.email').
     *
     * @param mixed $default
     *
     * @return mixed
     */
    public function data(?string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->data;
        }

        return self::dig($this->data, $key, $default);
    }

    /**
     * The payload as an array (an empty array when there is none).
     *
     * @return array<mixed>
     */
    public function all(): array
    {
        if (is_array($this->data)) {
            return $this->data;
        }

        return $this->data === null ? [] : [$this->data];
    }

    /**
     * First item of a list payload, or the value of a key in it.
     *
     * @param mixed $default
     *
     * @return mixed
     */
    public function first(?string $key = null, $default = null)
    {
        $all = $this->all();
        $first = $all === [] ? null : reset($all);

        if ($key === null) {
            return $first ?? $default;
        }

        return self::dig($first, $key, $default);
    }

    /**
     * Pluck one field from every row of a list payload, e.g. pluck('email').
     *
     * @return array<mixed>
     */
    public function pluck(string $key): array
    {
        $values = [];

        foreach ($this->all() as $row) {
            $values[] = self::dig($row, $key);
        }

        return $values;
    }

    /**
     * @return string[]
     */
    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        return $this->errors[0] ?? null;
    }

    /**
     * @return string[]
     */
    public function messages(): array
    {
        return $this->messages;
    }

    /**
     * @return string[]
     */
    public function warnings(): array
    {
        return $this->warnings;
    }

    /**
     * @return array<mixed>
     */
    public function metadata(): array
    {
        return $this->metadata;
    }

    /**
     * Totals when the call used ListOptions::paginate(): total_results, total_pages,
     * current_page, results_per_page... Null when the call was not paginated.
     *
     * @return array<string,mixed>|null
     */
    public function pagination(): ?array
    {
        $paginate = $this->metadata['paginate'] ?? $this->metadata['chunk'] ?? null;

        return is_array($paginate) ? $paginate : null;
    }

    // ---------------------------------------------------------------- raw access

    /**
     * Which API answered: Response::UAPI, Response::API2 or Response::WHM.
     */
    public function api(): string
    {
        return $this->api;
    }

    /**
     * The function that was called, e.g. "Email::add_pop" or "createacct".
     */
    public function endpoint(): string
    {
        return $this->endpoint;
    }

    public function httpStatus(): int
    {
        return $this->http->status();
    }

    public function body(): string
    {
        return $this->http->body();
    }

    /**
     * The whole decoded body, or null when the server did not return JSON.
     *
     * @return array<mixed>|null
     */
    public function json(): ?array
    {
        return $this->json;
    }

    public function http(): HttpResponse
    {
        return $this->http;
    }

    /**
     * Method and URL of the request (credentials are never included).
     *
     * @return array<string,mixed>
     */
    public function request(): array
    {
        return $this->request;
    }

    /**
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            'api' => $this->api,
            'endpoint' => $this->endpoint,
            'successful' => $this->successful,
            'data' => $this->data,
            'errors' => $this->errors,
            'messages' => $this->messages,
            'warnings' => $this->warnings,
            'metadata' => $this->metadata,
        ];
    }

    /**
     * The array shape returned by version 1 of this package, for the classic methods.
     *
     * @return array<string,mixed>
     */
    public function toLegacyArray(): array
    {
        $decoded = json_decode($this->http->body());

        $legacy = [
            'inputs' => ['url' => $this->request['url'] ?? ''],
            'curl_response' => [
                'curl_response' => $this->http->body(),
                'curl_response_decoded' => $decoded,
                'header_size' => 0,
                'headers' => ['Authorization: [hidden]'],
                'header' => '',
                'body' => $this->http->body(),
                'error' => $this->http->error(),
                'err_no' => $this->http->errorCode(),
            ],
        ];

        if ($this->successful) {
            $legacy['data'] = $decoded;
            $legacy['status'] = 'success';
        } else {
            $legacy['status'] = 'failed';
            $legacy['errors'] = $this->errors;
        }

        return $legacy;
    }

    #[\ReturnTypeWillChange]
    public function jsonSerialize()
    {
        return $this->toArray();
    }

    // ---------------------------------------------------------------- ArrayAccess / Countable / IteratorAggregate (over the payload)

    #[\ReturnTypeWillChange]
    public function offsetExists($offset)
    {
        return is_array($this->data) && array_key_exists($offset, $this->data);
    }

    #[\ReturnTypeWillChange]
    public function offsetGet($offset)
    {
        return is_array($this->data) ? ($this->data[$offset] ?? null) : null;
    }

    #[\ReturnTypeWillChange]
    public function offsetSet($offset, $value)
    {
        throw new \LogicException('API responses are read-only.');
    }

    #[\ReturnTypeWillChange]
    public function offsetUnset($offset)
    {
        throw new \LogicException('API responses are read-only.');
    }

    #[\ReturnTypeWillChange]
    public function count()
    {
        return count($this->all());
    }

    #[\ReturnTypeWillChange]
    public function getIterator()
    {
        return new \ArrayIterator($this->all());
    }

    // ---------------------------------------------------------------- parsing

    /**
     * @param array<mixed>|null $json
     */
    private function interpret(?array $json): void
    {
        if ($this->http->hasTransportError()) {
            $this->errors = [sprintf('Could not reach the server: %s', $this->http->error())];

            return;
        }

        if ($json === null) {
            $decoded = json_decode($this->http->body(), true);
            $json = is_array($decoded) ? $decoded : null;
        }

        $this->json = $json;

        if ($json === null) {
            $this->errors = [$this->describeUnexpectedBody()];

            return;
        }

        switch ($this->api) {
            case self::WHM:
                $this->interpretWhm($json);
                break;
            case self::API2:
                $this->interpretApi2($json);
                break;
            default:
                $this->interpretUapi($json);
        }

        if (! $this->successful && $this->errors === []) {
            $this->errors = [sprintf('%s failed without an error message (HTTP %d).', $this->endpoint, $this->http->status())];
        }
    }

    /**
     * @param array<mixed> $json
     */
    private function interpretUapi(array $json): void
    {
        // Some proxies wrap UAPI output in "result".
        if (! array_key_exists('status', $json) && isset($json['result']) && is_array($json['result'])) {
            $json = $json['result'];
        }

        $this->successful = (int) ($json['status'] ?? 0) === 1;
        $this->data = $json['data'] ?? null;
        $this->errors = self::strings($json['errors'] ?? null);
        $this->messages = self::strings($json['messages'] ?? null);
        $this->warnings = self::strings($json['warnings'] ?? null);
        $this->metadata = is_array($json['metadata'] ?? null) ? $json['metadata'] : [];
    }

    /**
     * @param array<mixed> $json
     */
    private function interpretApi2(array $json): void
    {
        $result = isset($json['cpanelresult']) && is_array($json['cpanelresult']) ? $json['cpanelresult'] : $json;

        $this->data = $result['data'] ?? null;
        $this->metadata = array_diff_key($result, ['data' => true]);
        $this->errors = self::strings($result['error'] ?? null);
        $this->successful = (int) ($result['event']['result'] ?? 0) === 1 && $this->errors === [];

        // Many API 2 functions report failure inside the first data row.
        if ($this->successful && is_array($this->data) && isset($this->data[0]) && is_array($this->data[0])
            && array_key_exists('result', $this->data[0]) && (string) $this->data[0]['result'] === '0') {
            $this->successful = false;
            $this->errors = self::strings($this->data[0]['reason'] ?? null);
        }
    }

    /**
     * @param array<mixed> $json
     */
    private function interpretWhm(array $json): void
    {
        $metadata = is_array($json['metadata'] ?? null) ? $json['metadata'] : [];

        $this->metadata = $metadata;
        $this->data = $json['data'] ?? null;
        $this->successful = (int) ($metadata['result'] ?? 0) === 1;

        if (! $this->successful) {
            $this->errors = self::strings($metadata['reason'] ?? ($json['error'] ?? null));
        }

        $output = is_array($metadata['output'] ?? null) ? $metadata['output'] : [];
        $this->messages = self::strings($output['messages'] ?? null);
        $this->warnings = self::strings($output['warnings'] ?? null);
    }

    private function describeUnexpectedBody(): string
    {
        $status = $this->http->status();
        $text = trim((string) preg_replace('/\s+/', ' ', strip_tags($this->http->body())));

        if ($status === 401 || $status === 403) {
            $hint = 'Access denied: check the username and API token, and that the token is allowed to call this function.';
            if (($this->request['auth'] ?? '') === 'password') {
                $hint .= ' cPanel 134 and later refuse password (Basic) logins on the cPanel ports by default: create an API token instead.';
            }
        } elseif ($status === 404) {
            $hint = 'Not found: check the host, the port (cPanel 2083, WHM 2087) and the module/function name.';
        } else {
            $hint = 'The server did not return JSON.';
        }

        if ($text !== '') {
            $hint .= ' Server said: '.(strlen($text) > 200 ? substr($text, 0, 200).'...' : $text);
        }

        return sprintf('%s (HTTP %d)', $hint, $status);
    }

    /**
     * @param mixed $value
     *
     * @return string[]
     */
    private static function strings($value): array
    {
        if ($value === null || $value === '' || $value === []) {
            return [];
        }

        if (is_object($value)) {
            $value = (array) $value;
        }

        if (! is_array($value)) {
            return [(string) $value];
        }

        $strings = [];
        array_walk_recursive($value, static function ($item) use (&$strings) {
            if ($item !== null && $item !== '') {
                $strings[] = (string) $item;
            }
        });

        return $strings;
    }

    /**
     * @param mixed $target
     * @param mixed $default
     *
     * @return mixed
     */
    private static function dig($target, string $key, $default = null)
    {
        foreach (explode('.', $key) as $segment) {
            if (is_array($target) && array_key_exists($segment, $target)) {
                $target = $target[$segment];
            } elseif (is_object($target) && isset($target->{$segment})) {
                $target = $target->{$segment};
            } else {
                return $default;
            }
        }

        return $target;
    }
}
