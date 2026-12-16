<?php

namespace MHasnainJafri\Cpanel\Modules\Whm;

use MHasnainJafri\Cpanel\Response;

/**
 * Hosting plans ("packages").
 */
class Packages extends Module
{
    public function list(): Response
    {
        return $this->call('listpkgs');
    }

    public function get(string $name): Response
    {
        return $this->call('getpkginfo', ['pkg' => $name]);
    }

    /**
     * Create a plan.
     *
     *     $whm->packages()->create('starter', ['quota' => 5120, 'bwlimit' => 51200, 'maxpop' => 10, 'maxsql' => 5]);
     *
     * @param array<string,mixed> $limits quota, bwlimit (MB), maxpop, maxsql, maxsub, maxaddon, maxpark, maxftp,
     *                                    hasshell, featurelist, max_email_per_hour...
     */
    public function create(string $name, array $limits = []): Response
    {
        return $this->call('addpkg', ['name' => $name] + $limits);
    }

    /**
     * @param array<string,mixed> $limits
     */
    public function update(string $name, array $limits): Response
    {
        return $this->call('editpkg', ['name' => $name] + $limits);
    }

    public function delete(string $name): Response
    {
        return $this->call('killpkg', ['pkgname' => $name]);
    }
}
