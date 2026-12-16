<?php

namespace MHasnainJafri\Cpanel\Modules\Whm;

use MHasnainJafri\Cpanel\Http\Query;
use MHasnainJafri\Cpanel\Response;

/**
 * WHM API tokens.
 */
class Tokens extends Module
{
    public function list(): Response
    {
        return $this->call('api_token_list');
    }

    /**
     * Create a token. The secret is in data('token') and is shown only once.
     *
     * @param string[]|null               $acls        limit the token to these privileges, e.g. ['list-accts', 'create-acct']
     * @param \DateTimeInterface|int|null $expiresAt
     * @param string[]|null               $allowedIps  only accept the token from these IPs / CIDR ranges
     */
    public function create(string $name, ?array $acls = null, $expiresAt = null, ?array $allowedIps = null): Response
    {
        if ($expiresAt instanceof \DateTimeInterface) {
            $expiresAt = $expiresAt->getTimestamp();
        }

        return $this->call('api_token_create', ['token_name' => $name, 'expires_at' => $expiresAt]
            + Query::increment('acl', $acls)
            + Query::increment('whitelist_ip', $allowedIps));
    }

    /**
     * Rename a token or change its privileges, expiry or allowed IPs. Null leaves a value unchanged.
     *
     * @param string[]|null               $acls
     * @param \DateTimeInterface|int|null $expiresAt
     * @param string[]|null               $allowedIps
     */
    public function update(string $name, ?string $newName = null, ?array $acls = null, $expiresAt = null, ?array $allowedIps = null): Response
    {
        if ($expiresAt instanceof \DateTimeInterface) {
            $expiresAt = $expiresAt->getTimestamp();
        }

        return $this->call('api_token_update', ['token_name' => $name, 'new_name' => $newName, 'expires_at' => $expiresAt]
            + Query::increment('acl', $acls)
            + Query::increment('whitelist_ip', $allowedIps));
    }

    public function revoke(string $name): Response
    {
        return $this->call('api_token_revoke', ['token_name' => $name]);
    }
}
