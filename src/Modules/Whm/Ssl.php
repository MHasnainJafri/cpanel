<?php

namespace MHasnainJafri\Cpanel\Modules\Whm;

use MHasnainJafri\Cpanel\Response;

/**
 * Certificates and AutoSSL across the server.
 */
class Ssl extends Module
{
    public function install(string $domain, string $certificate, string $key, ?string $caBundle = null, ?string $ip = null): Response
    {
        return $this->call('installssl', ['domain' => $domain, 'crt' => $certificate, 'key' => $key, 'cab' => $caBundle, 'ip' => $ip]);
    }

    /**
     * Run AutoSSL for one account, or for every account when $user is null.
     */
    public function runAutoSsl(?string $user = null): Response
    {
        return $user === null
            ? $this->call('start_autossl_check_for_all_users')
            : $this->call('start_autossl_check_for_one_user', ['username' => $user]);
    }

    /**
     * Why AutoSSL could not secure an account's domains.
     */
    public function autoSslProblems(string $user): Response
    {
        return $this->call('get_autossl_problems_for_user', ['username' => $user]);
    }

    public function autoSslProblemsForDomain(string $domain): Response
    {
        return $this->call('get_autossl_problems_for_domain', ['domain' => $domain]);
    }

    public function autoSslProviders(): Response
    {
        return $this->call('get_autossl_providers');
    }

    /**
     * Switch AutoSSL provider, e.g. "LetsEncrypt" or "cPanel" (Sectigo).
     */
    public function setAutoSslProvider(string $provider): Response
    {
        return $this->call('set_autossl_provider', ['provider' => $provider]);
    }
}
