<?php

namespace MHasnainJafri\Cpanel\Modules\Cpanel;

use MHasnainJafri\Cpanel\Http\Query;
use MHasnainJafri\Cpanel\Response;

/**
 * PHP versions and php.ini settings per website (UAPI "LangPHP").
 */
class Php extends Module
{
    /**
     * PHP versions installed on the server, e.g. ea-php82, ea-php83.
     */
    public function installedVersions(): Response
    {
        return $this->uapi('LangPHP', 'php_get_installed_versions');
    }

    public function systemDefault(): Response
    {
        return $this->uapi('LangPHP', 'php_get_system_default_version');
    }

    /**
     * The PHP version of every website, or of one website.
     */
    public function versions(?string $domain = null): Response
    {
        return $this->uapi('LangPHP', 'php_get_vhost_versions', ['vhost' => $domain]);
    }

    /**
     * Switch websites to a PHP version: setVersion('ea-php83', ['example.com', 'blog.example.com']).
     *
     * @param string|string[] $domains
     */
    public function setVersion(string $version, $domains): Response
    {
        return $this->uapi('LangPHP', 'php_set_vhost_versions', ['version' => $version, 'vhost' => array_values((array) $domains)]);
    }

    /**
     * Common php.ini directives (memory_limit, upload_max_filesize...) for a website.
     */
    public function directives(string $domain): Response
    {
        return $this->uapi('LangPHP', 'php_ini_get_user_basic_directives', ['type' => 'vhost', 'vhost' => $domain]);
    }

    /**
     * Set php.ini directives: setDirectives('example.com', ['memory_limit' => '512M', 'upload_max_filesize' => '64M']).
     *
     * @param array<string,string|int> $directives
     */
    public function setDirectives(string $domain, array $directives): Response
    {
        $list = [];
        foreach ($directives as $key => $value) {
            $list[] = $key.':'.$value;
        }

        return $this->uapi('LangPHP', 'php_ini_set_user_basic_directives', ['type' => 'vhost', 'vhost' => $domain] + Query::increment('directive', $list, 1));
    }

    /**
     * The raw php.ini of a website.
     */
    public function ini(string $domain): Response
    {
        return $this->uapi('LangPHP', 'php_ini_get_user_content', ['type' => 'vhost', 'vhost' => $domain]);
    }

    public function setIni(string $domain, string $content): Response
    {
        return $this->uapi('LangPHP', 'php_ini_set_user_content', ['type' => 'vhost', 'vhost' => $domain, 'content' => $content]);
    }
}
