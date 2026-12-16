<?php

namespace MHasnainJafri\Cpanel\Tests;

use MHasnainJafri\Cpanel\Cpanel;

class CpanelModulesTest extends TestCase
{
    /**
     * Each case: [call, "Module/function" (UAPI) or "api2:Module::function", expected params subset].
     *
     * @return array<string,array{0:callable,1:string,2:array<string,mixed>}>
     */
    private function cases(): array
    {
        return [
            // Email
            'email accounts' => [function (Cpanel $c) { return $c->email()->accounts(); }, 'Email/list_pops', []],
            'email accounts for domain' => [function (Cpanel $c) { return $c->email()->accounts('example.com'); }, 'Email/list_pops_with_disk', ['domain' => 'example.com', 'no_disk' => '1']],
            'email create' => [function (Cpanel $c) { return $c->email()->create('hello@example.com', 'pw', 1024); }, 'Email/add_pop', ['email' => 'hello', 'domain' => 'example.com', 'password' => 'pw', 'quota' => '1024']],
            'email delete' => [function (Cpanel $c) { return $c->email()->delete('hello@example.com'); }, 'Email/delete_pop', ['email' => 'hello', 'domain' => 'example.com']],
            'email password' => [function (Cpanel $c) { return $c->email()->changePassword('hello@example.com', 'new'); }, 'Email/passwd_pop', ['email' => 'hello', 'password' => 'new', 'domain' => 'example.com']],
            'email quota' => [function (Cpanel $c) { return $c->email()->setQuota('hello', 'unlimited', 'example.com'); }, 'Email/edit_pop_quota', ['email' => 'hello', 'domain' => 'example.com', 'quota' => 'unlimited']],
            'email suspend login' => [function (Cpanel $c) { return $c->email()->suspendLogin('hello@example.com'); }, 'Email/suspend_login', ['email' => 'hello@example.com']],
            'email forwarder' => [function (Cpanel $c) { return $c->email()->addForwarder('sales@example.com', 'boss@gmail.com'); }, 'Email/add_forwarder', ['domain' => 'example.com', 'email' => 'sales', 'fwdopt' => 'fwd', 'fwdemail' => 'boss@gmail.com']],
            'email delete forwarder' => [function (Cpanel $c) { return $c->email()->deleteForwarder('sales@example.com', 'boss@gmail.com'); }, 'Email/delete_forwarder', ['address' => 'sales@example.com', 'forwarder' => 'boss@gmail.com']],
            'email autoresponder' => [function (Cpanel $c) { return $c->email()->addAutoresponder('hi@example.com', 'Away', 'Back soon'); }, 'Email/add_auto_responder', ['email' => 'hi', 'domain' => 'example.com', 'from' => 'hi@example.com', 'subject' => 'Away', 'body' => 'Back soon', 'is_html' => '0', 'interval' => '8']],
            'email mx' => [function (Cpanel $c) { return $c->email()->addMx('example.com', 'mx.example.com', 5); }, 'Email/add_mx', ['domain' => 'example.com', 'exchanger' => 'mx.example.com', 'priority' => '5']],
            'email client settings' => [function (Cpanel $c) { return $c->email()->sendClientSettings('hi@example.com', 'me@example.com'); }, 'Email/dispatch_client_settings', ['account' => 'hi@example.com', 'to' => 'me@example.com']],

            // MySQL & Postgres
            'mysql create db' => [function (Cpanel $c) { return $c->mysql()->createDatabase('u_app'); }, 'Mysql/create_database', ['name' => 'u_app']],
            'mysql rename db' => [function (Cpanel $c) { return $c->databases()->renameDatabase('u_a', 'u_b'); }, 'Mysql/rename_database', ['oldname' => 'u_a', 'newname' => 'u_b']],
            'mysql grant list' => [function (Cpanel $c) { return $c->mysql()->grant('u_user', 'u_app', ['SELECT', 'INSERT']); }, 'Mysql/set_privileges_on_database', ['user' => 'u_user', 'database' => 'u_app', 'privileges' => 'SELECT,INSERT']],
            'mysql revoke' => [function (Cpanel $c) { return $c->mysql()->revoke('u_user', 'u_app'); }, 'Mysql/revoke_access_to_database', ['user' => 'u_user', 'database' => 'u_app']],
            'mysql password' => [function (Cpanel $c) { return $c->mysql()->changePassword('u_user', 'pw'); }, 'Mysql/set_password', ['user' => 'u_user', 'password' => 'pw']],
            'mysql remote host' => [function (Cpanel $c) { return $c->mysql()->addRemoteHost('203.0.113.4'); }, 'Mysql/add_host', ['host' => '203.0.113.4']],
            'postgres grant' => [function (Cpanel $c) { return $c->postgres()->grant('u_user', 'u_db'); }, 'Postgresql/grant_all_privileges', ['user' => 'u_user', 'database' => 'u_db']],

            // Domains
            'domains all' => [function (Cpanel $c) { return $c->domains()->all(); }, 'DomainInfo/list_domains', []],
            'subdomain create' => [function (Cpanel $c) { return $c->domains()->createSubdomain('blog', 'example.com', 'public_html/blog'); }, 'SubDomain/addsubdomain', ['domain' => 'blog', 'rootdomain' => 'example.com', 'dir' => 'public_html/blog']],
            'subdomain delete' => [function (Cpanel $c) { return $c->domains()->deleteSubdomain('blog.example.com'); }, 'SubDomain/delsubdomain', ['domain' => 'blog.example.com']],
            'addon create' => [function (Cpanel $c) { return $c->domains()->createAddonDomain('shop.io'); }, 'AddonDomain/addaddondomain', ['newdomain' => 'shop.io', 'subdomain' => 'shop', 'dir' => 'public_html/shop.io']],
            'addon delete' => [function (Cpanel $c) { return $c->domains()->deleteAddonDomain('shop.io', 'shop_example.com'); }, 'AddonDomain/deladdondomain', ['domain' => 'shop.io', 'subdomain' => 'shop_example.com']],
            'alias create' => [function (Cpanel $c) { return $c->domains()->createAlias('example.net'); }, 'Park/park', ['domain' => 'example.net']],
            'alias delete' => [function (Cpanel $c) { return $c->domains()->deleteAlias('example.net'); }, 'Park/unpark', ['domain' => 'example.net']],
            'docroot' => [function (Cpanel $c) { return $c->domains()->changeDocumentRoot('blog.example.com', 'public_html/b'); }, 'SubDomain/changedocroot', ['domain' => 'blog.example.com', 'docroot' => 'public_html/b']],
            'rename domain' => [function (Cpanel $c) { return $c->domains()->rename('old.com', 'new.com'); }, 'Domain/rename_domain', ['domain' => 'old.com', 'new_domain' => 'new.com']],

            // DNS & email auth
            'dns zone' => [function (Cpanel $c) { return $c->dns()->zone('example.com'); }, 'DNS/parse_zone', ['zone' => 'example.com']],
            'dns mass edit' => [function (Cpanel $c) { return $c->dns()->massEdit('example.com', ['add' => [['dname' => 'www', 'ttl' => 300, 'record_type' => 'A', 'data' => ['192.0.2.1']]], 'remove' => [4, 7]], 2024010101); }, 'DNS/mass_edit_zone', ['zone' => 'example.com', 'serial' => '2024010101', 'add' => '{"dname":"www","ttl":300,"record_type":"A","data":["192.0.2.1"]}', 'remove' => ['4', '7']]],
            'dkim' => [function (Cpanel $c) { return $c->dns()->enableDkim(['a.com', 'b.com']); }, 'EmailAuth/enable_dkim', ['domain' => ['a.com', 'b.com']]],
            'spf' => [function (Cpanel $c) { return $c->dns()->installSpf('a.com', 'v=spf1 +mx ~all'); }, 'EmailAuth/install_spf_records', ['domain' => 'a.com', 'record' => 'v=spf1 +mx ~all']],
            'dmarc' => [function (Cpanel $c) { return $c->dns()->applyDmarc('reject', 'a.com'); }, 'EmailAuth/apply_dmarc', ['policy' => 'reject', 'domain' => 'a.com']],

            // SSL
            'ssl install' => [function (Cpanel $c) { return $c->ssl()->install('example.com', 'CERT', 'KEY', 'CA'); }, 'SSL/install_ssl', ['domain' => 'example.com', 'cert' => 'CERT', 'key' => 'KEY', 'cabundle' => 'CA']],
            'autossl run' => [function (Cpanel $c) { return $c->ssl()->runAutoSsl(); }, 'SSL/start_autossl_check', []],
            'autossl exclude' => [function (Cpanel $c) { return $c->ssl()->excludeFromAutoSsl(['a.com', 'b.com']); }, 'SSL/add_autossl_excluded_domains', ['domains' => 'a.com,b.com']],
            'force https' => [function (Cpanel $c) { return $c->ssl()->forceHttps('a.com'); }, 'SSL/toggle_ssl_redirect_for_domains', ['domains' => 'a.com', 'state' => '1']],

            // FTP
            'ftp create' => [function (Cpanel $c) { return $c->ftp()->create('deploy@example.com', 'pw', null, 500, 'public_html'); }, 'Ftp/add_ftp', ['user' => 'deploy', 'domain' => 'example.com', 'pass' => 'pw', 'quota' => '500', 'homedir' => 'public_html']],
            'ftp delete' => [function (Cpanel $c) { return $c->ftp()->delete('deploy', 'example.com', true); }, 'Ftp/delete_ftp', ['user' => 'deploy', 'domain' => 'example.com', 'destroy' => '1']],
            'ftp password' => [function (Cpanel $c) { return $c->ftp()->changePassword('deploy@example.com', 'x'); }, 'Ftp/passwd', ['user' => 'deploy', 'pass' => 'x', 'domain' => 'example.com']],

            // Files
            'files list' => [function (Cpanel $c) { return $c->files()->list('public_html', ['show_hidden' => 1]); }, 'Fileman/list_files', ['dir' => 'public_html', 'show_hidden' => '1']],
            'files read' => [function (Cpanel $c) { return $c->files()->read('public_html', '.htaccess'); }, 'Fileman/get_file_content', ['dir' => 'public_html', 'file' => '.htaccess']],
            'files write' => [function (Cpanel $c) { return $c->files()->write('public_html', 'index.html', '<h1>Hi</h1>'); }, 'Fileman/save_file_content', ['dir' => 'public_html', 'file' => 'index.html', 'content' => '<h1>Hi</h1>']],
            'files copy' => [function (Cpanel $c) { return $c->files()->copy('a.txt', 'b.txt'); }, 'Fileman/copy_file', ['source' => 'a.txt', 'destination' => 'b.txt']],
            'files trash' => [function (Cpanel $c) { return $c->files()->trash('old'); }, 'Fileman/trash_file', ['path' => 'old']],
            'files mkdir' => [function (Cpanel $c) { return $c->files()->createDirectory('public_html', 'uploads'); }, 'api2:Fileman::mkdir', ['path' => 'public_html', 'name' => 'uploads', 'permissions' => '0755']],
            'files chmod' => [function (Cpanel $c) { return $c->files()->chmod('public_html/x.php', '0600'); }, 'api2:Fileman::fileop', ['op' => 'chmod', 'sourcefiles' => 'public_html/x.php', 'metadata' => '0600', 'doubledecode' => '0']],
            'files extract' => [function (Cpanel $c) { return $c->files()->extract('site.zip', 'public_html'); }, 'api2:Fileman::fileop', ['op' => 'extract', 'sourcefiles' => 'site.zip', 'destfiles' => 'public_html']],

            // Cron
            'cron add' => [function (Cpanel $c) { return $c->cron()->add('*/5 * * * *', 'php artisan schedule:run'); }, 'api2:Cron::add_line', ['minute' => '*/5', 'hour' => '*', 'day' => '*', 'month' => '*', 'weekday' => '*', 'command' => 'php artisan schedule:run']],
            'cron alias' => [function (Cpanel $c) { return $c->cron()->add('@daily', 'backup.sh'); }, 'api2:Cron::add_line', ['minute' => '0', 'hour' => '0', 'day' => '*', 'month' => '*', 'weekday' => '*']],
            'cron update' => [function (Cpanel $c) { return $c->cron()->update('abc', '0 3 * * 1', 'x'); }, 'api2:Cron::edit_line', ['linekey' => 'abc', 'minute' => '0', 'hour' => '3', 'weekday' => '1', 'command' => 'x']],
            'cron delete' => [function (Cpanel $c) { return $c->cron()->delete(3); }, 'api2:Cron::remove_line', ['line' => '3']],

            // Backups
            'backup full' => [function (Cpanel $c) { return $c->backups()->createFull('me@example.com'); }, 'Backup/fullbackup_to_homedir', ['email' => 'me@example.com']],
            'backup list' => [function (Cpanel $c) { return $c->backups()->list(); }, 'Backup/list_backups', []],
            'website backup' => [function (Cpanel $c) { return $c->backups()->createWebsiteBackup('example.com'); }, 'WebsiteBackup/create_backup', ['domain' => 'example.com']],

            // PHP
            'php set version' => [function (Cpanel $c) { return $c->php()->setVersion('ea-php83', ['a.com', 'b.com']); }, 'LangPHP/php_set_vhost_versions', ['version' => 'ea-php83', 'vhost' => ['a.com', 'b.com']]],
            'php directives' => [function (Cpanel $c) { return $c->php()->setDirectives('a.com', ['memory_limit' => '512M', 'upload_max_filesize' => '64M']); }, 'LangPHP/php_ini_set_user_basic_directives', ['type' => 'vhost', 'vhost' => 'a.com', 'directive-1' => 'memory_limit:512M', 'directive-2' => 'upload_max_filesize:64M']],

            // Redirects, tokens, stats
            'redirect' => [function (Cpanel $c) { return $c->redirects()->create('a.com', 'https://b.com', '/old', false); }, 'Mime/add_redirect', ['domain' => 'a.com', 'redirect' => 'https://b.com', 'src' => '/old', 'type' => 'temp', 'redirect_wildcard' => '0', 'redirect_www' => '0']],
            'token create' => [function (Cpanel $c) { return $c->tokens()->create('deploy', 1893456000); }, 'Tokens/create_full_access', ['name' => 'deploy', 'expires_at' => '1893456000']],
            'token revoke' => [function (Cpanel $c) { return $c->tokens()->revoke('deploy'); }, 'Tokens/revoke', ['name' => 'deploy']],
            'usage' => [function (Cpanel $c) { return $c->stats()->usage(); }, 'ResourceUsage/get_usages', []],
            'stats bar' => [function (Cpanel $c) { return $c->stats()->statsBar(['diskusage', 'bandwidthusage']); }, 'StatsBar/get_stats', ['display' => 'diskusage|bandwidthusage']],

            // Git & apps
            'git clone' => [function (Cpanel $c) { return $c->git()->create('app', '/home/u/repositories/app', 'https://github.com/acme/app.git'); }, 'VersionControl/create', ['name' => 'app', 'repository_root' => '/home/u/repositories/app', 'type' => 'git', 'source_repository' => '{"remote_name":"origin","url":"https://github.com/acme/app.git"}']],
            'git pull' => [function (Cpanel $c) { return $c->git()->pull('/home/u/repositories/app', 'main'); }, 'VersionControl/update', ['repository_root' => '/home/u/repositories/app', 'branch' => 'main']],
            'git deploy' => [function (Cpanel $c) { return $c->git()->deploy('/home/u/repositories/app'); }, 'VersionControlDeployment/create', ['repository_root' => '/home/u/repositories/app']],
            'app register' => [function (Cpanel $c) { return $c->apps()->register('api', 'a.com', 'api', '/api', ['NODE_ENV' => 'production', 'PORT' => 3000]); }, 'PassengerApps/register_application', ['name' => 'api', 'domain' => 'a.com', 'path' => 'api', 'base_uri' => '/api', 'deployment_mode' => 'production', 'enabled' => '1', 'envvar_name' => ['NODE_ENV', 'PORT'], 'envvar_value' => ['production', '3000']]],
        ];
    }

    public function test_every_module_method_calls_the_right_function(): void
    {
        foreach ($this->cases() as $name => [$call, $endpoint, $expected]) {
            $this->transport->requests = [];
            $this->transport->push(strpos($endpoint, 'api2:') === 0
                ? ['cpanelresult' => ['data' => [], 'event' => ['result' => 1]]]
                : self::uapiOk([]));

            $response = $call($this->cpanel());
            $request = $this->transport->last();

            $this->assertTrue($response->successful(), $name);

            if (strpos($endpoint, 'api2:') === 0) {
                [$module, $function] = explode('::', substr($endpoint, 5));
                $this->assertStringEndsWith('/json-api/cpanel', $request['url'], $name);
                $this->assertSame($module, $request['params']['cpanel_jsonapi_module'], $name);
                $this->assertSame($function, $request['params']['cpanel_jsonapi_func'], $name);
            } else {
                $this->assertStringEndsWith('/execute/'.$endpoint, $request['url'], $name);
            }

            foreach ($expected as $key => $value) {
                $this->assertArrayHasKey($key, $request['params'], $name.': missing '.$key);
                $this->assertSame($value, $request['params'][$key], $name.': '.$key);
            }
        }
    }

    public function test_domains_fall_back_to_api2_on_older_servers(): void
    {
        $this->transport
            ->push(self::uapiError('Failed to load module “AddonDomain”: Can’t locate Cpanel/API/AddonDomain.pm'))
            ->push(['cpanelresult' => ['data' => [['result' => 1, 'reason' => 'ok']], 'event' => ['result' => 1]]]);

        $response = $this->cpanel()->domains()->createAddonDomain('shop.io', 'public_html/shop');

        $this->assertTrue($response->successful());
        $this->assertCount(2, $this->transport->requests);
        $this->assertSame('AddonDomain', $this->transport->last()['params']['cpanel_jsonapi_module']);
        $this->assertSame('addaddondomain', $this->transport->last()['params']['cpanel_jsonapi_func']);
        $this->assertSame('shop.io', $this->transport->last()['params']['newdomain']);
    }

    public function test_domains_do_not_fall_back_on_ordinary_errors(): void
    {
        $this->transport->push(self::uapiError('The domain “shop.io” already exists.'));

        $response = $this->cpanel()->domains()->createAddonDomain('shop.io');

        $this->assertTrue($response->failed());
        $this->assertCount(1, $this->transport->requests);
    }

    public function test_dns_records_are_decoded_and_serial_is_fetched(): void
    {
        $zone = self::uapiOk([
            ['line_index' => 0, 'type' => 'control', 'text_b64' => base64_encode('$TTL 14400')],
            ['line_index' => 2, 'type' => 'record', 'record_type' => 'SOA', 'dname_b64' => base64_encode('example.com.'), 'ttl' => 86400,
                'data_b64' => array_map('base64_encode', ['ns1.example.com.', 'admin.example.com.', '2024051501', '3600', '1800', '1209600', '86400'])],
            ['line_index' => 9, 'type' => 'record', 'record_type' => 'A', 'dname_b64' => base64_encode('www'), 'ttl' => 300, 'data_b64' => [base64_encode('192.0.2.1')]],
        ]);

        $this->transport->push($zone);
        $records = $this->cpanel()->dns()->records('example.com', 'A');
        $this->assertSame([['line_index' => 9, 'type' => 'A', 'name' => 'www', 'ttl' => 300, 'data' => ['192.0.2.1']]], $records);

        $this->transport->push($zone)->push(self::uapiOk(['new_serial' => 2024051502]));
        $response = $this->cpanel()->dns()->addRecord('example.com', 'blog', 'CNAME', 'example.com.');

        $this->assertTrue($response->successful());
        $this->assertSame('2024051501', $this->transport->last()['params']['serial']);
        $this->assertSame('{"dname":"blog","ttl":14400,"record_type":"CNAME","data":["example.com."]}', $this->transport->last()['params']['add']);
    }

    public function test_create_database_with_user_stops_at_first_failure(): void
    {
        $this->transport->push(self::uapiOk())->push(self::uapiError('User exists'));

        $response = $this->cpanel()->mysql()->createDatabaseWithUser('u_app', 'u_app', 'pw');

        $this->assertTrue($response->failed());
        $this->assertSame(['User exists'], $response->errors());
        $this->assertCount(2, $this->transport->requests);
    }

    public function test_file_upload_sends_curl_files(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'cpanel-test');
        file_put_contents($path, 'hello');

        try {
            $this->cpanel()->files()->upload('public_html', [$path]);
        } finally {
            unlink($path);
        }

        $params = $this->transport->last()['params'];
        $this->assertInstanceOf(\CURLFile::class, $params['file-0']);
        $this->assertSame('public_html', $params['dir']);
    }

    public function test_invalid_cron_schedule(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->cpanel()->cron()->add('every day', 'x');
    }

    public function test_webmail_login(): void
    {
        $this->transport->push(self::uapiOk(['session' => 'bob:abc', 'token' => '/cpsess123', 'hostname' => null]));

        $login = $this->cpanel()->email()->webmailLogin('bob@example.com');

        $this->assertSame(['action' => 'https://example.com:2096/cpsess123/login', 'session' => 'bob:abc'], $login);
        $this->assertSame(['login' => 'bob', 'domain' => 'example.com'], $this->transport->last()['params']);
    }
}
