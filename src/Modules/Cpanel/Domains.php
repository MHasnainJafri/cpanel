<?php

namespace MHasnainJafri\Cpanel\Modules\Cpanel;

use MHasnainJafri\Cpanel\Response;

/**
 * Subdomains, addon domains and parked (alias) domains.
 *
 * Addon and alias domains use the UAPI functions added in cPanel 138. On older servers,
 * where those UAPI modules do not exist, the call falls back to cPanel API 2 automatically.
 */
class Domains extends Module
{
    /**
     * Every domain on the account, grouped as main_domain, addon_domains, parked_domains, sub_domains.
     */
    public function all(): Response
    {
        return $this->uapi('DomainInfo', 'list_domains');
    }

    public function main(): Response
    {
        return $this->uapi('DomainInfo', 'primary_domain');
    }

    /**
     * Hosting details (document root, IP, PHP handler...) for every domain.
     */
    public function details(): Response
    {
        return $this->uapi('DomainInfo', 'domains_data', ['format' => 'list']);
    }

    public function detailsFor(string $domain): Response
    {
        return $this->uapi('DomainInfo', 'single_domain_data', ['domain' => $domain]);
    }

    // ------------------------------------------------------------- subdomains

    public function subdomains(): Response
    {
        return $this->uapiOrApi2('SubDomain', 'listsubdomains');
    }

    /**
     * Create blog.example.com: createSubdomain('blog', 'example.com', 'public_html/blog').
     */
    public function createSubdomain(string $subdomain, string $rootDomain, ?string $documentRoot = null): Response
    {
        return $this->uapi('SubDomain', 'addsubdomain', [
            'domain' => $subdomain,
            'rootdomain' => $rootDomain,
            'dir' => $documentRoot,
            'canoff' => 0,
            'disallowdot' => 0,
        ]);
    }

    /**
     * Delete a subdomain, given in full (blog.example.com).
     */
    public function deleteSubdomain(string $fullDomain): Response
    {
        return $this->uapiOrApi2('SubDomain', 'delsubdomain', ['domain' => $fullDomain]);
    }

    /**
     * Change the document root of a subdomain or addon domain.
     */
    public function changeDocumentRoot(string $domain, string $documentRoot): Response
    {
        return $this->uapi('SubDomain', 'changedocroot', ['domain' => $domain, 'docroot' => $documentRoot]);
    }

    // ------------------------------------------------------------- addon domains

    public function addonDomains(): Response
    {
        return $this->uapiOrApi2('AddonDomain', 'listaddondomains');
    }

    /**
     * Host another website on this account.
     *
     * @param string|null $subdomain the internal subdomain label cPanel links it to; derived from the domain when omitted
     */
    public function createAddonDomain(string $domain, ?string $documentRoot = null, ?string $subdomain = null): Response
    {
        $params = [
            'newdomain' => $domain,
            'subdomain' => $subdomain ?? self::labelFor($domain),
            'dir' => $documentRoot ?? 'public_html/'.$domain,
        ];

        return $this->uapiOrApi2('AddonDomain', 'addaddondomain', $params);
    }

    /**
     * @param string|null $subdomain the linked subdomain in "label_maindomain.com" form; derived when omitted
     */
    public function deleteAddonDomain(string $domain, ?string $subdomain = null): Response
    {
        if ($subdomain === null) {
            $main = $this->main()->data('domain');
            $subdomain = self::labelFor($domain).'_'.(is_string($main) ? $main : '');
        }

        $params = ['domain' => $domain, 'subdomain' => $subdomain];

        return $this->uapiOrApi2('AddonDomain', 'deladdondomain', $params);
    }

    // ------------------------------------------------------------- alias (parked) domains

    public function aliases(): Response
    {
        return $this->uapiOrApi2('Park', 'listparkeddomains');
    }

    /**
     * Point another domain at the same website (an "alias", formerly "parked" domain).
     */
    public function createAlias(string $domain, ?string $onDomain = null): Response
    {
        return $this->uapiOrApi2('Park', 'park', ['domain' => $domain, 'topdomain' => $onDomain]);
    }

    public function deleteAlias(string $domain): Response
    {
        return $this->uapiOrApi2('Park', 'unpark', ['domain' => $domain]);
    }

    // ------------------------------------------------------------- helpers

    /**
     * Rename a primary, addon or alias domain (cPanel 138+).
     */
    public function rename(string $domain, string $newDomain, ?string $documentRoot = null): Response
    {
        return $this->uapi('Domain', 'rename_domain', ['domain' => $domain, 'new_domain' => $newDomain, 'docroot' => $documentRoot]);
    }

    private static function labelFor(string $domain): string
    {
        $label = explode('.', strtolower($domain))[0];

        return (string) preg_replace('/[^a-z0-9]/', '', $label);
    }
}
