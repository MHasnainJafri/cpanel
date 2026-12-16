<?php

namespace MHasnainJafri\Cpanel\Tests;

use MHasnainJafri\Cpanel\Exceptions\ApiException;
use MHasnainJafri\Cpanel\Response;
use MHasnainJafri\Cpanel\Whm;

class WhmClientTest extends TestCase
{
    public function test_call_uses_api_version_1_and_whm_token(): void
    {
        $this->transport->push(self::whmOk(['version' => '11.130.0.1']));

        $response = $this->whm()->call('version');

        $request = $this->transport->last();
        $this->assertTrue($response->successful());
        $this->assertSame(Response::WHM, $response->api());
        $this->assertSame('https://server.example.com:2087/json-api/version', $request['url']);
        $this->assertSame('whm root:WHMTOKEN', $request['headers']['Authorization']);
        $this->assertSame('1', $request['params']['api.version']);
    }

    public function test_reseller_username(): void
    {
        (new Whm('server.example.com', 'T', 'reseller1'))->setTransport($this->transport)->call('listaccts');

        $this->assertSame('whm reseller1:T', $this->transport->last()['headers']['Authorization']);
    }

    public function test_uapi_as_user_unwraps_the_nested_result(): void
    {
        $this->transport->push(self::whmOk(['uapi' => self::uapiOk([['email' => 'hi@site.com']])]));

        $response = $this->whm()->uapiAs('bob', 'Email', 'list_pops', ['domain' => 'site.com']);

        $request = $this->transport->last();
        $this->assertSame(Response::UAPI, $response->api());
        $this->assertTrue($response->successful());
        $this->assertSame('hi@site.com', $response->data('0.email'));
        $this->assertSame('https://server.example.com:2087/json-api/uapi_cpanel', $request['url']);
        $this->assertSame('bob', $request['params']['cpanel.user']);
        $this->assertSame('Email', $request['params']['cpanel.module']);
        $this->assertSame('list_pops', $request['params']['cpanel.function']);
        $this->assertSame('site.com', $request['params']['domain']);
    }

    public function test_uapi_as_user_reports_inner_failures(): void
    {
        $this->transport->push(self::whmOk(['uapi' => self::uapiError('Mailbox exists')]));

        $response = $this->whm()->uapiAs('bob', 'Email', 'add_pop');

        $this->assertTrue($response->failed());
        $this->assertSame(['Mailbox exists'], $response->errors());
    }

    public function test_uapi_as_user_reports_whm_level_failures(): void
    {
        $this->transport->push(self::whmError('User does not exist'));

        $response = $this->whm()->uapiAs('nobody', 'Email', 'list_pops');

        $this->assertTrue($response->failed());
        $this->assertSame(['User does not exist'], $response->errors());
    }

    public function test_as_user_gives_a_full_cpanel_client(): void
    {
        $this->transport->push(self::whmOk(['uapi' => self::uapiOk(['database' => 'bob_app'])]));

        $cpanel = $this->whm()->asUser('bob');
        $response = $cpanel->mysql()->createDatabase('bob_app');

        $this->assertSame('bob', $cpanel->username());
        $this->assertTrue($response->successful());
        $this->assertSame('Mysql', $this->transport->last()['params']['cpanel.module']);
        $this->assertSame('create_database', $this->transport->last()['params']['cpanel.function']);
    }

    public function test_as_user_api2_proxy(): void
    {
        $this->transport->push(['cpanelresult' => ['data' => [['line' => 3]], 'event' => ['result' => 1]]]);

        $response = $this->whm()->asUser('bob')->api2('Cron', 'listcron');

        $request = $this->transport->last();
        $this->assertTrue($response->successful());
        $this->assertSame('https://server.example.com:2087/json-api/cpanel', $request['url']);
        $this->assertSame('bob', $request['params']['cpanel_jsonapi_user']);
    }

    public function test_as_user_inherits_throw_on_error(): void
    {
        $this->transport->push(self::whmOk(['uapi' => self::uapiError('Nope')]));

        $this->expectException(ApiException::class);

        $this->whm()->throwOnError()->asUser('bob')->email()->accounts();
    }

    public function test_environment_variables(): void
    {
        $_ENV['WHM_HOST'] = 'whm.example.com';
        $_ENV['WHM_API_TOKEN'] = 'ENVWHM';

        try {
            $whm = new Whm();
            $whm->setTransport($this->transport);
            $whm->call('version');
        } finally {
            unset($_ENV['WHM_HOST'], $_ENV['WHM_API_TOKEN']);
        }

        $this->assertSame('https://whm.example.com:2087/json-api/version', $this->transport->last()['url']);
        $this->assertSame('whm root:ENVWHM', $this->transport->last()['headers']['Authorization']);
    }
}
