<?php

namespace MHasnainJafri\Cpanel\Modules\Cpanel;

use MHasnainJafri\Cpanel\Response;

/**
 * SSL/TLS certificates and AutoSSL (UAPI "SSL").
 */
class Ssl extends Module
{
    /**
     * Installed certificates per website, with expiry dates.
     */
    public function installed(): Response
    {
        return $this->uapi('SSL', 'installed_hosts');
    }

    public function certificates(): Response
    {
        return $this->uapi('SSL', 'list_certs');
    }

    public function keys(): Response
    {
        return $this->uapi('SSL', 'list_keys');
    }

    /**
     * Install a certificate. The key may be omitted if it is already stored on the account.
     */
    public function install(string $domain, string $certificate, ?string $key = null, ?string $caBundle = null): Response
    {
        return $this->uapi('SSL', 'install_ssl', ['domain' => $domain, 'cert' => $certificate, 'key' => $key, 'cabundle' => $caBundle]);
    }

    public function uninstall(string $domain): Response
    {
        return $this->uapi('SSL', 'delete_ssl', ['domain' => $domain]);
    }

    /**
     * Install the best certificate already on the account for a domain, if any.
     */
    public function bestFor(string $domain): Response
    {
        return $this->uapi('SSL', 'fetch_best_for_domain', ['domain' => $domain]);
    }

    /**
     * Generate a private key. $type: rsa-2048, rsa-4096, ecdsa-prime256v1, ecdsa-secp384r1.
     */
    public function generateKey(string $type = 'rsa-2048', ?string $friendlyName = null): Response
    {
        return $this->uapi('SSL', 'generate_key', ['keytype' => $type, 'friendly_name' => $friendlyName]);
    }

    // ------------------------------------------------------------- AutoSSL

    /**
     * Run AutoSSL for this account now.
     */
    public function runAutoSsl(): Response
    {
        return $this->uapi('SSL', 'start_autossl_check');
    }

    public function isAutoSslRunning(): Response
    {
        return $this->uapi('SSL', 'is_autossl_check_in_progress');
    }

    /**
     * Domains AutoSSL could not secure, with the reason.
     */
    public function autoSslProblems(): Response
    {
        return $this->uapi('SSL', 'get_autossl_problems');
    }

    public function autoSslExcludedDomains(): Response
    {
        return $this->uapi('SSL', 'get_autossl_excluded_domains');
    }

    /**
     * @param string|string[] $domains
     */
    public function excludeFromAutoSsl($domains): Response
    {
        return $this->uapi('SSL', 'add_autossl_excluded_domains', ['domains' => implode(',', (array) $domains)]);
    }

    /**
     * @param string|string[] $domains
     */
    public function includeInAutoSsl($domains): Response
    {
        return $this->uapi('SSL', 'remove_autossl_excluded_domains', ['domains' => implode(',', (array) $domains)]);
    }

    /**
     * Turn the automatic HTTP to HTTPS redirect on or off.
     *
     * @param string|string[] $domains
     */
    public function forceHttps($domains, bool $enabled = true): Response
    {
        return $this->uapi('SSL', 'toggle_ssl_redirect_for_domains', ['domains' => implode(',', (array) $domains), 'state' => $enabled ? 1 : 0]);
    }
}
