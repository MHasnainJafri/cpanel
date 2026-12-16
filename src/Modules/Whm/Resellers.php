<?php

namespace MHasnainJafri\Cpanel\Modules\Whm;

use MHasnainJafri\Cpanel\Response;

/**
 * Reseller accounts and their privileges.
 */
class Resellers extends Module
{
    public function list(): Response
    {
        return $this->call('listresellers');
    }

    /**
     * Give an existing cPanel account reseller privileges.
     *
     * @param bool $ownsItself make the reseller the owner of its own account
     */
    public function create(string $user, bool $ownsItself = true): Response
    {
        return $this->call('setupreseller', ['user' => $user, 'makeowner' => $ownsItself ? 1 : 0]);
    }

    /**
     * Remove reseller privileges (the cPanel account stays).
     */
    public function delete(string $user): Response
    {
        return $this->call('unsetupreseller', ['user' => $user]);
    }

    /**
     * Usage and account totals for a reseller.
     */
    public function stats(string $user): Response
    {
        return $this->call('resellerstats', ['user' => $user]);
    }

    public function accountCounts(?string $user = null): Response
    {
        return $this->call('acctcounts', ['user' => $user]);
    }

    /**
     * Apply a saved privilege list (ACL) to a reseller.
     */
    public function setAcl(string $user, string $aclList): Response
    {
        return $this->call('setacls', ['reseller' => $user, 'acllist' => $aclList]);
    }

    public function acls(): Response
    {
        return $this->call('listacls');
    }

    public function suspend(string $user, ?string $reason = null): Response
    {
        return $this->call('suspendreseller', ['user' => $user, 'reason' => $reason]);
    }

    public function unsuspend(string $user): Response
    {
        return $this->call('unsuspendreseller', ['user' => $user]);
    }
}
