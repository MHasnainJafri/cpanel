<?php

namespace MHasnainJafri\Cpanel\Http;

/**
 * The default transport: plain ext-curl, no third-party dependencies.
 */
class CurlTransport implements Transport
{
    public function send(string $method, string $url, array $headers, array $fields, array $options): HttpResponse
    {
        $method = strtoupper($method);
        $multipart = false;

        foreach ($fields as $field) {
            if ($field[1] instanceof \CURLFile) {
                $multipart = true;
                break;
            }
        }

        if ($method === 'GET' && $fields !== []) {
            $url .= (strpos($url, '?') === false ? '?' : '&').Query::build($fields);
        }

        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name.': '.$value;
        }

        $curl = curl_init();

        $curlOptions = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_TIMEOUT => (int) ($options['timeout'] ?? 30),
            CURLOPT_CONNECTTIMEOUT => (int) ($options['connect_timeout'] ?? 10),
            CURLOPT_SSL_VERIFYPEER => (bool) ($options['verify_ssl'] ?? true),
            CURLOPT_SSL_VERIFYHOST => ($options['verify_ssl'] ?? true) ? 2 : 0,
            CURLOPT_CUSTOMREQUEST => $method,
        ];

        if ($method !== 'GET') {
            if ($multipart) {
                // cURL builds the multipart body itself; names must be unique.
                $body = [];
                foreach ($fields as $field) {
                    $body[$field[0]] = $field[1];
                }
                $curlOptions[CURLOPT_POSTFIELDS] = $body;
            } else {
                $curlOptions[CURLOPT_POSTFIELDS] = Query::build($fields);
                $headerLines[] = 'Content-Type: application/x-www-form-urlencoded';
            }
        }

        $curlOptions[CURLOPT_HTTPHEADER] = $headerLines;
        curl_setopt_array($curl, $curlOptions);

        $raw = curl_exec($curl);
        $errno = curl_errno($curl);
        $error = curl_error($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $headerSize = (int) curl_getinfo($curl, CURLINFO_HEADER_SIZE);

        if (PHP_VERSION_ID < 80000) {
            curl_close($curl);
        }

        if ($raw === false || $errno !== 0) {
            return new HttpResponse($status, '', [], $error !== '' ? $error : 'Unknown cURL error', $errno !== 0 ? $errno : -1);
        }

        $rawHeaders = (string) substr((string) $raw, 0, $headerSize);
        $body = (string) substr((string) $raw, $headerSize);

        return new HttpResponse($status, $body, self::parseHeaders($rawHeaders));
    }

    /**
     * @return array<string,string>
     */
    private static function parseHeaders(string $raw): array
    {
        $headers = [];
        // Only keep the last header block (after any 100-continue / redirects).
        $blocks = preg_split("/\r?\n\r?\n/", trim($raw));
        $last = is_array($blocks) ? (string) end($blocks) : '';

        foreach (preg_split("/\r?\n/", $last) ?: [] as $line) {
            if (strpos($line, ':') !== false) {
                [$name, $value] = explode(':', $line, 2);
                $headers[strtolower(trim($name))] = trim($value);
            }
        }

        return $headers;
    }
}
