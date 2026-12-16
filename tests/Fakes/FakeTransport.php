<?php

namespace MHasnainJafri\Cpanel\Tests\Fakes;

use MHasnainJafri\Cpanel\Http\HttpResponse;
use MHasnainJafri\Cpanel\Http\Transport;

/**
 * Records requests and replays queued responses.
 */
class FakeTransport implements Transport
{
    /** @var array<int,array<string,mixed>> */
    public $requests = [];

    /** @var HttpResponse[] */
    private $queue = [];

    /**
     * @param array<mixed>|string $body
     */
    public function push($body, int $status = 200): self
    {
        $this->queue[] = new HttpResponse($status, is_string($body) ? $body : (string) json_encode($body));

        return $this;
    }

    public function pushError(string $message, int $code): self
    {
        $this->queue[] = new HttpResponse(0, '', [], $message, $code);

        return $this;
    }

    public function send(string $method, string $url, array $headers, array $fields, array $options): HttpResponse
    {
        $params = [];
        foreach ($fields as $field) {
            if (array_key_exists($field[0], $params)) {
                $params[$field[0]] = array_merge((array) $params[$field[0]], [$field[1]]);
            } else {
                $params[$field[0]] = $field[1];
            }
        }

        $this->requests[] = compact('method', 'url', 'headers', 'params', 'options');

        return array_shift($this->queue) ?? new HttpResponse(200, '{"status":1,"data":null,"errors":null}');
    }

    /**
     * @return array<string,mixed>
     */
    public function last(): array
    {
        return end($this->requests) ?: [];
    }
}
