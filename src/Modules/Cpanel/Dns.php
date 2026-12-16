<?php

namespace MHasnainJafri\Cpanel\Modules\Cpanel;

use MHasnainJafri\Cpanel\Response;

/**
 * DNS zone records and email authentication (SPF, DKIM, DMARC).
 *
 * Record edits use UAPI DNS::mass_edit_zone, which needs the zone's current serial;
 * the helpers below fetch it for you.
 */
class Dns extends Module
{
    /**
     * Parsed records of a zone. Each row has line_index, type, dname_b64, data_b64...
     * (names and values are base64 encoded by cPanel; use records() for decoded rows).
     */
    public function zone(string $zone): Response
    {
        return $this->uapi('DNS', 'parse_zone', ['zone' => $zone]);
    }

    /**
     * The zone's records with names and values decoded: [['line_index', 'type', 'name', 'ttl', 'data' => [...]], ...].
     *
     * @return array<int,array<string,mixed>>
     */
    public function records(string $zone, ?string $type = null): array
    {
        $records = [];

        foreach ($this->zone($zone)->throw()->all() as $row) {
            if (! is_array($row) || ($row['type'] ?? '') !== 'record') {
                continue;
            }
            if ($type !== null && strcasecmp((string) ($row['record_type'] ?? ''), $type) !== 0) {
                continue;
            }

            $records[] = [
                'line_index' => $row['line_index'] ?? null,
                'type' => $row['record_type'] ?? null,
                'name' => base64_decode((string) ($row['dname_b64'] ?? ''), true) ?: '',
                'ttl' => $row['ttl'] ?? null,
                'data' => array_map(static function ($value) {
                    return base64_decode((string) $value, true) ?: '';
                }, (array) ($row['data_b64'] ?? [])),
            ];
        }

        return $records;
    }

    /**
     * Add a record: addRecord('example.com', 'www', 'CNAME', 'example.com.').
     *
     * @param string|string[] $value one value, or several parts (e.g. ['10', 'mail.example.com.'] for MX)
     */
    public function addRecord(string $zone, string $name, string $type, $value, int $ttl = 14400): Response
    {
        return $this->massEdit($zone, ['add' => [self::record($name, $type, $value, $ttl)]]);
    }

    /**
     * Replace the record at $lineIndex (see records()).
     *
     * @param string|string[] $value
     */
    public function editRecord(string $zone, int $lineIndex, string $name, string $type, $value, int $ttl = 14400): Response
    {
        return $this->massEdit($zone, ['edit' => [self::record($name, $type, $value, $ttl) + ['line_index' => $lineIndex]]]);
    }

    /**
     * @param int|int[] $lineIndexes
     */
    public function deleteRecord(string $zone, $lineIndexes): Response
    {
        return $this->massEdit($zone, ['remove' => array_map('intval', (array) $lineIndexes)]);
    }

    /**
     * Apply several changes atomically.
     *
     * @param array{add?:array<int,array<string,mixed>>,edit?:array<int,array<string,mixed>>,remove?:int[]} $changes
     *        add/edit items: ['dname' => 'www', 'record_type' => 'A', 'ttl' => 300, 'data' => ['192.0.2.1']]
     * @param int|null $serial the zone's current SOA serial; fetched when omitted
     */
    public function massEdit(string $zone, array $changes, ?int $serial = null): Response
    {
        if ($serial === null) {
            $serial = $this->serial($zone);
        }

        $params = ['zone' => $zone, 'serial' => $serial];

        foreach (['add', 'edit'] as $key) {
            if (! empty($changes[$key])) {
                $params[$key] = array_map(static function ($item) {
                    return (string) json_encode($item, JSON_UNESCAPED_SLASHES);
                }, array_values($changes[$key]));
            }
        }

        if (! empty($changes['remove'])) {
            $params['remove'] = array_values($changes['remove']);
        }

        return $this->uapi('DNS', 'mass_edit_zone', $params);
    }

    /**
     * The current SOA serial of a zone.
     */
    public function serial(string $zone): int
    {
        foreach ($this->zone($zone)->throw()->all() as $row) {
            if (is_array($row) && ($row['record_type'] ?? '') === 'SOA') {
                $data = (array) ($row['data_b64'] ?? []);
                // SOA data: mname, rname, serial, refresh, retry, expire, minimum
                if (isset($data[2])) {
                    return (int) base64_decode((string) $data[2], true);
                }
            }
        }

        throw new \RuntimeException(sprintf('Could not find the SOA serial of the "%s" zone.', $zone));
    }

    /**
     * Public DNS lookup of a domain, as seen by the server.
     */
    public function lookup(string $domain): Response
    {
        return $this->uapi('DNS', 'lookup', ['domain' => $domain]);
    }

    /**
     * Reset a zone to the server's default records.
     */
    public function reset(string $domain): Response
    {
        return $this->uapi('ZoneEdit', 'resetzone', ['domain' => $domain]);
    }

    // ------------------------------------------------------------- email authentication

    /**
     * @param string|string[] $domains
     */
    public function enableDkim($domains): Response
    {
        return $this->uapi('EmailAuth', 'enable_dkim', ['domain' => (array) $domains]);
    }

    /**
     * @param string|string[] $domains
     */
    public function disableDkim($domains): Response
    {
        return $this->uapi('EmailAuth', 'disable_dkim', ['domain' => (array) $domains]);
    }

    /**
     * Install an SPF record, e.g. installSpf('example.com', 'v=spf1 +a +mx include:_spf.google.com ~all').
     */
    public function installSpf(string $domain, string $record): Response
    {
        return $this->uapi('EmailAuth', 'install_spf_records', ['domain' => $domain, 'record' => $record]);
    }

    /**
     * Publish a DMARC policy: none, quarantine or reject.
     *
     * @param string|string[]|null $domains all domains when null
     */
    public function applyDmarc(string $policy = 'quarantine', $domains = null): Response
    {
        return $this->uapi('EmailAuth', 'apply_dmarc', ['policy' => $policy, 'domain' => $domains === null ? null : (array) $domains]);
    }

    /**
     * Check SPF, DKIM, DMARC and PTR for a domain in one go.
     *
     * @return array{spf:Response,dkim:Response,dmarc:Response,ptr:Response}
     */
    public function validateEmailAuth(string $domain): array
    {
        return [
            'spf' => $this->uapi('EmailAuth', 'validate_current_spfs', ['domain' => $domain]),
            'dkim' => $this->uapi('EmailAuth', 'validate_current_dkims', ['domain' => $domain]),
            'dmarc' => $this->uapi('EmailAuth', 'validate_current_dmarcs', ['domain' => $domain]),
            'ptr' => $this->uapi('EmailAuth', 'validate_current_ptrs', ['domain' => $domain]),
        ];
    }

    /**
     * @param string|string[] $value
     *
     * @return array<string,mixed>
     */
    private static function record(string $name, string $type, $value, int $ttl): array
    {
        return [
            'dname' => $name,
            'ttl' => $ttl,
            'record_type' => strtoupper($type),
            'data' => array_values(array_map('strval', (array) $value)),
        ];
    }
}
