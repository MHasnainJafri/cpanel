<?php

namespace MHasnainJafri\Cpanel\Modules\Cpanel;

use MHasnainJafri\Cpanel\Response;

/**
 * cPanel API tokens (UAPI "Tokens").
 */
class Tokens extends Module
{
    public function list(): Response
    {
        return $this->uapi('Tokens', 'list');
    }

    /**
     * Create a token. The secret is in data('token') and is shown only once.
     *
     * @param \DateTimeInterface|int|null $expiresAt
     */
    public function create(string $name, $expiresAt = null, bool $readOnly = false): Response
    {
        if ($expiresAt instanceof \DateTimeInterface) {
            $expiresAt = $expiresAt->getTimestamp();
        }

        return $this->uapi('Tokens', 'create_full_access', ['name' => $name, 'expires_at' => $expiresAt, 'readonly' => $readOnly ? 1 : null]);
    }

    public function rename(string $name, string $newName): Response
    {
        return $this->uapi('Tokens', 'rename', ['name' => $name, 'new_name' => $newName]);
    }

    public function revoke(string $name): Response
    {
        return $this->uapi('Tokens', 'revoke', ['name' => $name]);
    }
}
