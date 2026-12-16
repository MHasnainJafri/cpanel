<?php

namespace MHasnainJafri\Cpanel\Tests;

use MHasnainJafri\Cpanel\ListOptions;

class NewFeaturesTest extends TestCase
{
    public function test_list_options_for_uapi(): void
    {
        $params = ListOptions::make()
            ->filter('email', 'gmail', 'contains')
            ->sortBy('diskused', 'numeric', true)
            ->paginate(3, 25)
            ->forUapi();

        $this->assertSame([
            'api.filter' => 1,
            'api.filter_column' => 'email',
            'api.filter_term' => 'gmail',
            'api.filter_type' => 'contains',
            'api.sort' => 1,
            'api.sort_column' => 'diskused',
            'api.sort_reverse' => 1,
            'api.sort_method' => 'numeric',
            'api.paginate' => 1,
            'api.paginate_size' => 25,
            'api.paginate_start' => 51,
        ], $params);
    }

    public function test_list_options_for_whm(): void
    {
        $params = ListOptions::make()
            ->filter('domain', 'shop', 'contains')
            ->filter('plan', 'pro', 'eq')
            ->sortBy('user')
            ->paginate(1, 10)
            ->columns(['user', 'domain'])
            ->forWhm();

        $this->assertSame([
            'api.filter.enable' => 1,
            'api.filter.a.field' => 'domain',
            'api.filter.a.arg0' => 'shop',
            'api.filter.a.type' => 'contains',
            'api.filter.b.field' => 'plan',
            'api.filter.b.arg0' => 'pro',
            'api.filter.b.type' => 'eq',
            'api.sort.enable' => 1,
            'api.sort.a.field' => 'user',
            'api.sort.a.reverse' => 0,
            'api.chunk.enable' => 1,
            'api.chunk.size' => 10,
            'api.chunk.start' => 1,
            'api.columns.enable' => 1,
            'api.columns.a' => 'user',
            'api.columns.b' => 'domain',
        ], $params);
    }

    public function test_pagination_metadata(): void
    {
        $this->transport->push(['status' => 1, 'data' => [], 'errors' => null, 'metadata' => ['paginate' => ['total_results' => 120, 'total_pages' => 5]]]);

        $response = $this->cpanel()->uapi('Email', 'list_pops', ListOptions::make()->paginate(1, 25)->forUapi());

        $this->assertSame(120, $response->pagination()['total_results']);
        $this->assertSame('1', $this->transport->last()['params']['api.paginate']);
    }

    public function test_whm_batch(): void
    {
        $this->transport->push(self::whmOk(['result' => [self::whmOk(), self::whmOk()]]));

        $response = $this->whm()->batch([
            ['suspendacct', ['user' => 'bob', 'reason' => 'Unpaid invoice']],
            ['version'],
        ], true);

        $this->assertTrue($response->successful());
        $this->assertSame([
            'suspendacct?user=bob&reason=Unpaid%20invoice',
            'version',
        ], $this->transport->last()['params']['command']);
        $this->assertSame('1', $this->transport->last()['params']['abort_on_error']);
    }

    public function test_password_auth_rejection_explains_the_cpanel_134_change(): void
    {
        $this->transport->push('<html>Access denied</html>', 401);

        $response = $this->cpanel(['token' => null, 'password' => 'secret'])->email()->accounts();

        $this->assertStringContainsString('API token', $response->firstError());
        $this->assertStringContainsString('134', $response->firstError());
    }

    public function test_wordpress_and_web_apps(): void
    {
        $cpanel = $this->cpanel();

        $cpanel->wordpress()->install('example.com', 'My Blog');
        $this->assertStringEndsWith('/execute/WPX/create_website', $this->transport->last()['url']);
        $this->assertSame(['domain' => 'example.com', 'title' => 'My Blog'], $this->transport->last()['params']);

        $cpanel->wordpress()->loginUrl('42');
        $this->assertStringEndsWith('/execute/WPX/get_credentials', $this->transport->last()['url']);

        $cpanel->webApps()->create('shop', 'https://github.com/acme/shop.git', 'git', ['parent' => 'example.com']);
        $this->assertStringEndsWith('/execute/WebApp/stage', $this->transport->last()['url']);
        $this->assertSame(['name' => 'shop', 'source' => 'https://github.com/acme/shop.git', 'source_type' => 'git', 'parent' => 'example.com'], $this->transport->last()['params']);

        $cpanel->webApps()->delete('shop');
        $this->assertSame(['name' => 'shop', 'verify' => '1', 'delete_database' => '0'], $this->transport->last()['params']);
    }

    public function test_new_whm_functions(): void
    {
        $whm = $this->whm();

        $whm->server()->eolPhpSites();
        $this->assertStringEndsWith('/json-api/eol_php_sites', $this->transport->last()['url']);

        $whm->dns()->setDefaultDmarc('v=DMARC1; p=quarantine;');
        $this->assertSame('v=DMARC1; p=quarantine;', $this->transport->last()['params']['record']);

        $whm->accounts()->setDocumentRoot('acme', 'public_html/current');
        $this->assertSame(['api.version' => '1', 'username' => 'acme', 'docroot' => 'public_html/current'], $this->transport->last()['params']);

        $whm->tokens()->update('ci', 'deploy', null, null, ['198.51.100.7']);
        $this->assertSame(['api.version' => '1', 'token_name' => 'ci', 'new_name' => 'deploy', 'whitelist_ip-0' => '198.51.100.7'], $this->transport->last()['params']);
    }
}
