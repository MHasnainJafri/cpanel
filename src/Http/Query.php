<?php

namespace MHasnainJafri\Cpanel\Http;

/**
 * Builds cPanel-friendly query strings.
 *
 * cPanel expects a repeated parameter for multiple values (vhost=a&vhost=b),
 * not PHP's bracket notation (vhost[0]=a), so parameters are normalised into
 * an ordered list of [name, value] pairs first.
 */
final class Query
{
    /**
     * Turn a parameter map into an ordered list of [name, value] pairs.
     *
     * - null values are dropped, so optional arguments can be passed straight through;
     * - booleans become 1 / 0;
     * - lists become repeated parameters;
     * - associative arrays / objects are JSON encoded.
     *
     * @param array<string,mixed> $params
     *
     * @return array<int,array{0:string,1:mixed}>
     */
    public static function fields(array $params): array
    {
        $fields = [];

        foreach ($params as $name => $value) {
            $name = (string) $name;

            if ($value === null) {
                continue;
            }

            if (is_array($value) && self::isList($value)) {
                foreach ($value as $item) {
                    if ($item !== null) {
                        $fields[] = [$name, self::scalar($item)];
                    }
                }
                continue;
            }

            $fields[] = [$name, self::scalar($value)];
        }

        return $fields;
    }

    /**
     * Expand a list into incremented parameter names, the format some cPanel and WHM
     * functions require: increment('acl', ['a', 'b']) gives ['acl-0' => 'a', 'acl-1' => 'b'].
     *
     * @param array<mixed>|null $values
     *
     * @return array<string,mixed>
     */
    public static function increment(string $name, ?array $values, int $start = 0): array
    {
        $params = [];

        foreach (array_values((array) $values) as $index => $value) {
            $params[$name.'-'.($index + $start)] = $value;
        }

        return $params;
    }

    /**
     * @param array<int,array{0:string,1:mixed}> $fields
     */
    public static function build(array $fields): string
    {
        $parts = [];

        foreach ($fields as $field) {
            $value = $field[1] instanceof \CURLFile ? $field[1]->getFilename() : (string) $field[1];
            $parts[] = rawurlencode($field[0]).'='.rawurlencode($value);
        }

        return implode('&', $parts);
    }

    /**
     * @param mixed $value
     *
     * @return mixed string or \CURLFile
     */
    private static function scalar($value)
    {
        if ($value instanceof \CURLFile) {
            return $value;
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_array($value) || is_object($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        return (string) $value;
    }

    /**
     * @param array<mixed> $value
     */
    private static function isList(array $value): bool
    {
        return $value === [] || array_keys($value) === range(0, count($value) - 1);
    }
}
