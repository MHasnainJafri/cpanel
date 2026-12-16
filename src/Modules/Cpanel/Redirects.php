<?php

namespace MHasnainJafri\Cpanel\Modules\Cpanel;

use MHasnainJafri\Cpanel\Response;

/**
 * Website redirects (UAPI "Mime").
 */
class Redirects extends Module
{
    public function list(?string $domain = null): Response
    {
        return $this->uapi('Mime', 'list_redirects', ['domain' => $domain]);
    }

    /**
     * Redirect a path to another URL:
     *
     *     $cpanel->redirects()->create('example.com', 'https://new-site.com', '/old-page');
     *
     * @param bool $permanent 301 when true, 302 when false
     * @param int  $www       0 with and without www (default), 1 only without www, 2 only with www
     */
    public function create(string $domain, string $destination, string $path = '/', bool $permanent = true, bool $wildcard = false, int $www = 0): Response
    {
        return $this->uapi('Mime', 'add_redirect', [
            'domain' => $domain,
            'redirect' => $destination,
            'src' => $path,
            'type' => $permanent ? 'permanent' : 'temp',
            'redirect_wildcard' => $wildcard ? 1 : 0,
            'redirect_www' => $www,
        ]);
    }

    public function delete(string $domain, string $path = '/'): Response
    {
        return $this->uapi('Mime', 'delete_redirect', ['domain' => $domain, 'src' => $path]);
    }
}
