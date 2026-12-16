<?php

namespace MHasnainJafri\Cpanel\Tests;

use MHasnainJafri\Cpanel\Whm;

class WhmModulesTest extends TestCase
{
    /**
     * @return array<string,array{0:callable,1:string,2:array<string,mixed>}>
     */
    private function cases(): array
    {
        return [
            'list accounts' => [function (Whm $w) { return $w->accounts()->list('acme.com', 'domain'); }, 'listaccts', ['search' => 'acme.com', 'searchtype' => 'domain']],
            'account summary' => [function (Whm $w) { return $w->accounts()->get('acme'); }, 'accountsummary', ['user' => 'acme']],
            'create account' => [function (Whm $w) { return $w->accounts()->create('acme', 'acme.com', 'pw', ['plan' => 'starter', 'contactemail' => 'o@acme.com']); }, 'createacct', ['username' => 'acme', 'domain' => 'acme.com', 'password' => 'pw', 'plan' => 'starter', 'contactemail' => 'o@acme.com']],
            'delete account' => [function (Whm $w) { return $w->accounts()->delete('acme'); }, 'removeacct', ['username' => 'acme', 'keepdns' => '0']],
            'suspend' => [function (Whm $w) { return $w->accounts()->suspend('acme', 'Unpaid invoice'); }, 'suspendacct', ['user' => 'acme', 'reason' => 'Unpaid invoice']],
            'unsuspend' => [function (Whm $w) { return $w->accounts()->unsuspend('acme'); }, 'unsuspendacct', ['user' => 'acme']],
            'password' => [function (Whm $w) { return $w->accounts()->changePassword('acme', 'pw2'); }, 'passwd', ['user' => 'acme', 'password' => 'pw2']],
            'change plan' => [function (Whm $w) { return $w->accounts()->changePlan('acme', 'pro'); }, 'changepackage', ['user' => 'acme', 'pkg' => 'pro']],
            'modify' => [function (Whm $w) { return $w->accounts()->modify('acme', ['MAXPOP' => 50]); }, 'modifyacct', ['user' => 'acme', 'MAXPOP' => '50']],
            'quota' => [function (Whm $w) { return $w->accounts()->setDiskQuota('acme', 2048); }, 'editquota', ['user' => 'acme', 'quota' => '2048']],
            'bandwidth limit' => [function (Whm $w) { return $w->accounts()->setBandwidthLimit('acme', 'unlimited'); }, 'limitbw', ['user' => 'acme', 'bwlimit' => 'unlimited']],
            'owner of' => [function (Whm $w) { return $w->accounts()->ownerOf('acme.com'); }, 'getdomainowner', ['domain' => 'acme.com']],
            'emails for' => [function (Whm $w) { return $w->accounts()->emailAccounts('acme'); }, 'list_pops_for', ['user' => 'acme']],

            'packages' => [function (Whm $w) { return $w->packages()->list(); }, 'listpkgs', []],
            'add package' => [function (Whm $w) { return $w->packages()->create('starter', ['quota' => 5120]); }, 'addpkg', ['name' => 'starter', 'quota' => '5120']],
            'edit package' => [function (Whm $w) { return $w->packages()->update('starter', ['maxpop' => 10]); }, 'editpkg', ['name' => 'starter', 'maxpop' => '10']],
            'delete package' => [function (Whm $w) { return $w->packages()->delete('starter'); }, 'killpkg', ['pkgname' => 'starter']],

            'resellers' => [function (Whm $w) { return $w->resellers()->list(); }, 'listresellers', []],
            'make reseller' => [function (Whm $w) { return $w->resellers()->create('acme'); }, 'setupreseller', ['user' => 'acme', 'makeowner' => '1']],
            'reseller acl' => [function (Whm $w) { return $w->resellers()->setAcl('acme', 'basic'); }, 'setacls', ['reseller' => 'acme', 'acllist' => 'basic']],

            'zones' => [function (Whm $w) { return $w->dns()->zones(); }, 'listzones', []],
            'zone' => [function (Whm $w) { return $w->dns()->zone('acme.com'); }, 'parse_dns_zone', ['zone' => 'acme.com']],
            'add zone' => [function (Whm $w) { return $w->dns()->createZone('acme.com', '192.0.2.5'); }, 'adddns', ['domain' => 'acme.com', 'ip' => '192.0.2.5']],
            'add record' => [function (Whm $w) { return $w->dns()->addRecord('acme.com', 'www', 'a', ['address' => '192.0.2.5'], 300); }, 'addzonerecord', ['domain' => 'acme.com', 'name' => 'www', 'class' => 'IN', 'type' => 'A', 'ttl' => '300', 'address' => '192.0.2.5']],
            'remove record' => [function (Whm $w) { return $w->dns()->deleteRecord('acme.com', 12); }, 'removezonerecord', ['zone' => 'acme.com', 'line' => '12']],

            'install ssl' => [function (Whm $w) { return $w->ssl()->install('acme.com', 'C', 'K'); }, 'installssl', ['domain' => 'acme.com', 'crt' => 'C', 'key' => 'K']],
            'autossl user' => [function (Whm $w) { return $w->ssl()->runAutoSsl('acme'); }, 'start_autossl_check_for_one_user', ['username' => 'acme']],
            'autossl all' => [function (Whm $w) { return $w->ssl()->runAutoSsl(); }, 'start_autossl_check_for_all_users', []],

            'version' => [function (Whm $w) { return $w->server()->version(); }, 'version', []],
            'load' => [function (Whm $w) { return $w->server()->loadAverage(); }, 'systemloadavg', []],
            'disk' => [function (Whm $w) { return $w->server()->diskUsage(); }, 'getdiskusage', []],
            'restart' => [function (Whm $w) { return $w->server()->restartService('httpd'); }, 'restartservice', ['service' => 'httpd']],
            'bandwidth' => [function (Whm $w) { return $w->server()->bandwidth(5, 2026, 'acme'); }, 'showbw', ['month' => '5', 'year' => '2026', 'search' => 'acme', 'searchtype' => 'user']],

            'backup dates' => [function (Whm $w) { return $w->backups()->dates(); }, 'backup_date_list', []],
            'backup users' => [function (Whm $w) { return $w->backups()->usersOn('2026-01-01'); }, 'backup_user_list', ['restore_point' => '2026-01-01']],

            'session' => [function (Whm $w) { return $w->sessions()->create('acme', 'webmaild'); }, 'create_user_session', ['user' => 'acme', 'service' => 'webmaild']],
            'token create' => [function (Whm $w) { return $w->tokens()->create('ci', ['list-accts', 'create-acct'], 1893456000, ['203.0.113.0/24']); }, 'api_token_create', ['token_name' => 'ci', 'acl-0' => 'list-accts', 'acl-1' => 'create-acct', 'expires_at' => '1893456000', 'whitelist_ip-0' => '203.0.113.0/24']],
            'token revoke' => [function (Whm $w) { return $w->tokens()->revoke('ci'); }, 'api_token_revoke', ['token_name' => 'ci']],
        ];
    }

    public function test_every_module_method_calls_the_right_function(): void
    {
        foreach ($this->cases() as $name => [$call, $function, $expected]) {
            $this->transport->requests = [];
            $this->transport->push(self::whmOk([]));

            $response = $call($this->whm());
            $request = $this->transport->last();

            $this->assertTrue($response->successful(), $name);
            $this->assertSame('https://server.example.com:2087/json-api/'.$function, $request['url'], $name);
            $this->assertSame('1', $request['params']['api.version'], $name);

            foreach ($expected as $key => $value) {
                $this->assertArrayHasKey($key, $request['params'], $name.': missing '.$key);
                $this->assertSame($value, $request['params'][$key], $name.': '.$key);
            }
        }
    }

    public function test_login_url(): void
    {
        $this->transport->push(self::whmOk(['url' => 'https://server.example.com:2083/cpsess1/login/?session=acme:x', 'expires' => 1]));

        $this->assertSame('https://server.example.com:2083/cpsess1/login/?session=acme:x', $this->whm()->loginUrl('acme'));
    }

    public function test_login_url_is_null_on_failure(): void
    {
        $this->transport->push(self::whmError('User does not exist'));

        $this->assertNull($this->whm()->loginUrl('nobody'));
    }

    public function test_restore_queues_then_activates(): void
    {
        $this->transport->push(self::whmOk())->push(self::whmOk(['active' => 1]));

        $response = $this->whm()->backups()->restore('acme', '2026-01-01');

        $this->assertTrue($response->successful());
        $this->assertSame('https://server.example.com:2087/json-api/restore_queue_add_task', $this->transport->requests[0]['url']);
        $this->assertSame('https://server.example.com:2087/json-api/restore_queue_activate', $this->transport->requests[1]['url']);
    }
}
