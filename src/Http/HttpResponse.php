<?php

namespace MHasnainJafri\Cpanel\Http;

/**
 * A raw HTTP response, before it is interpreted as a cPanel or WHM API result.
 */
final class HttpResponse
{
    /** @var int */
    private $status;

    /** @var string */
    private $body;

    /** @var array<string,string> */
    private $headers;

    /** @var string */
    private $error;

    /** @var int */
    private $errorCode;

    /**
     * @param array<string,string> $headers
     */
    public function __construct(int $status, string $body, array $headers = [], string $error = '', int $errorCode = 0)
    {
        $this->status = $status;
        $this->body = $body;
        $this->headers = $headers;
        $this->error = $error;
        $this->errorCode = $errorCode;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): string
    {
        return $this->body;
    }

    /**
     * @return array<string,string>
     */
    public function headers(): array
    {
        return $this->headers;
    }

    /**
     * Transport-level error message (DNS failure, timeout, TLS error...), empty when none.
     */
    public function error(): string
    {
        return $this->error;
    }

    /**
     * Transport-level error code (a cURL errno for the default transport), 0 when none.
     */
    public function errorCode(): int
    {
        return $this->errorCode;
    }

    public function hasTransportError(): bool
    {
        return $this->errorCode !== 0 || $this->error !== '';
    }
}
