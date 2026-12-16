<?php

namespace MHasnainJafri\Cpanel\Http;

/**
 * Sends a single HTTP request. Implement this interface to plug in your own
 * HTTP stack (Guzzle, Symfony HttpClient, a PSR-18 client, a test double...).
 */
interface Transport
{
    /**
     * @param string               $method  HTTP method (GET or POST).
     * @param string               $url     Absolute URL, including any query string.
     * @param array<string,string> $headers Header name => value.
     * @param array<int,array{0:string,1:mixed}> $fields Ordered list of [name, value] pairs.
     *                                      Values are strings or \CURLFile instances.
     * @param array<string,mixed>  $options timeout, connect_timeout, verify_ssl.
     */
    public function send(string $method, string $url, array $headers, array $fields, array $options): HttpResponse;
}
