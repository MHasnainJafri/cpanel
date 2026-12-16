<?php

namespace MHasnainJafri\Cpanel\Modules\Whm;

use MHasnainJafri\Cpanel\Response;

/**
 * Server-wide DNS zones.
 */
class Dns extends Module
{
    public function zones(): Response
    {
        return $this->call('listzones');
    }

    /**
     * Parsed records of a zone (names and values are base64 encoded, as in UAPI DNS::parse_zone).
     */
    public function zone(string $zone): Response
    {
        return $this->call('parse_dns_zone', ['zone' => $zone]);
    }

    /**
     * Create a zone for a domain pointing at an IP.
     */
    public function createZone(string $domain, string $ip): Response
    {
        return $this->call('adddns', ['domain' => $domain, 'ip' => $ip]);
    }

    public function deleteZone(string $domain): Response
    {
        return $this->call('killdns', ['domain' => $domain]);
    }

    public function resetZone(string $domain): Response
    {
        return $this->call('resetzone', ['domain' => $domain]);
    }

    /**
     * Add a record. Pass the type-specific fields in $fields:
     *
     *     $whm->dns()->addRecord('example.com', 'www', 'A', ['address' => '192.0.2.10']);
     *     $whm->dns()->addRecord('example.com', 'mail', 'CNAME', ['cname' => 'example.com.']);
     *     $whm->dns()->addRecord('example.com', 'example.com.', 'TXT', ['txtdata' => 'v=spf1 +mx ~all']);
     *
     * @param array<string,mixed> $fields address, cname, txtdata, exchange, preference...
     */
    public function addRecord(string $domain, string $name, string $type, array $fields, int $ttl = 14400): Response
    {
        return $this->call('addzonerecord', ['domain' => $domain, 'name' => $name, 'class' => 'IN', 'type' => strtoupper($type), 'ttl' => $ttl] + $fields);
    }

    /**
     * @param array<string,mixed> $fields name, type and the type-specific fields
     */
    public function editRecord(string $domain, int $line, array $fields, int $ttl = 14400): Response
    {
        return $this->call('editzonerecord', ['domain' => $domain, 'line' => $line, 'class' => 'IN', 'ttl' => $ttl] + $fields);
    }

    public function deleteRecord(string $zone, int $line): Response
    {
        return $this->call('removezonerecord', ['zone' => $zone, 'line' => $line]);
    }

    /**
     * Apply several changes at once (same format as the cPanel Dns::massEdit helper).
     *
     * @param array{add?:array<int,array<string,mixed>>,edit?:array<int,array<string,mixed>>,remove?:int[]} $changes
     */
    public function massEdit(string $zone, int $serial, array $changes): Response
    {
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

        return $this->call('mass_edit_dns_zone', $params);
    }

    /**
     * The DMARC record new domains get by default.
     */
    public function defaultDmarc(): Response
    {
        return $this->call('get_default_dmarc_record');
    }

    /**
     * Set the default DMARC record, e.g. "v=DMARC1; p=quarantine;". Pass "" to restore cPanel's default.
     */
    public function setDefaultDmarc(string $record): Response
    {
        return $this->call('set_default_dmarc_record', ['record' => $record]);
    }

    public function mxRecords(string $domain): Response
    {
        return $this->call('listmxs', ['domain' => $domain]);
    }
}
