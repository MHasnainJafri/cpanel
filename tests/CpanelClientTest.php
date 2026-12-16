<?php

namespace MHasnainJafri\Cpanel\Tests;

use MHasnainJafri\Cpanel\Cpanel;
use MHasnainJafri\Cpanel\Exceptions\ApiException;
use MHasnainJafri\Cpanel\Exceptions\ConfigurationException;

class CpanelClientTest extends TestCase
{
    public function test_uapi_call_is_a_post_with_token_auth(): void
    {
        $this->transport->push(self::uapiOk([]));

        $this->cpanel()->uapi('Email', 'list_pops', ['domain' => 'example.com', 'skip' => null]);

        $request = $this->transport->last();
        $this->assertSame('POST', $request['method']);
        $this->assertSame('https://example.com:2083/execute/Email/list_pops', $request['url']);
        $this->assertSame('cpanel exampleuser:CPTOKEN', $request['headers']['Authorization']);
        $this->assertSame(['domain' => 'example.com'], $request['params']);
        $this->assertTrue($request['options']['verify_ssl']);
    }

    public function test_password_auth_uses_basic(): void
    {
        $this->cpanel(['token' => null, 'password' => 'secret'])->uapi('Email', 'list_pops');

        $this->assertSame('Basic '.base64_encode('exampleuser:secret'), $this->transport->last()['headers']['Authorization']);
    }

    public function test_host_can_be_a_full_url(): void
    {
        $this->cpanel(['host' => 'http://cp.example.com:2082', 'verify_ssl' => 'false'])->uapi('Mysql', 'list_databases');

        $request = $this->transport->last();
        $this->assertSame('http://cp.example.com:2082/execute/Mysql/list_databases', $request['url']);
        $this->assertFalse($request['options']['verify_ssl']);
    }

    public function test_v1_positional_constructor_still_works(): void
    {
        $cpanel = new Cpanel('example.com', 'TOKEN', 'bob', 'https', 2083);
        $cpanel->setTransport($this->transport);

        $cpanel->uapi('Email', 'count_pops');

        $this->assertSame('cpanel bob:TOKEN', $this->transport->last()['headers']['Authorization']);
    }

    public function test_environment_variables_are_used_when_no_options_are_given(): void
    {
        $_ENV['CPANEL_DOMAIN'] = 'env.example.com';
        $_ENV['CPANEL_USERNAME'] = 'envuser';
        $_ENV['CPANEL_API_TOKEN'] = 'ENVTOKEN';

        try {
            $cpanel = new Cpanel();
            $cpanel->setTransport($this->transport);
            $cpanel->uapi('Email', 'count_pops');
        } finally {
            unset($_ENV['CPANEL_DOMAIN'], $_ENV['CPANEL_USERNAME'], $_ENV['CPANEL_API_TOKEN']);
        }

        $this->assertSame('https://env.example.com:2083/execute/Email/count_pops', $this->transport->last()['url']);
        $this->assertSame('cpanel envuser:ENVTOKEN', $this->transport->last()['headers']['Authorization']);
    }

    public function test_list_parameters_are_repeated_and_booleans_are_numeric(): void
    {
        $this->cpanel()->uapi('LangPHP', 'php_set_vhost_versions', ['vhost' => ['a.com', 'b.com'], 'flag' => true]);

        $this->assertSame(['vhost' => ['a.com', 'b.com'], 'flag' => '1'], $this->transport->last()['params']);
    }

    public function test_missing_configuration_throws_a_clear_exception(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('host');

        (new Cpanel(['username' => 'bob', 'token' => 'x', 'transport' => $this->transport]))->uapi('Email', 'count_pops');
    }

    public function test_throw_on_error(): void
    {
        $this->transport->push(self::uapiError('Nope'));

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('Nope');

        $this->cpanel()->throwOnError()->uapi('Email', 'add_pop');
    }

    public function test_connection_failures_are_retried(): void
    {
        $this->transport->pushError("Couldn't connect", 7)->push(self::uapiOk(5));

        $response = $this->cpanel(['retries' => 2, 'retry_delay' => 0])->uapi('Email', 'count_pops');

        $this->assertTrue($response->successful());
        $this->assertCount(2, $this->transport->requests);
        $this->assertSame(2, $response->request()['attempts']);
    }

    public function test_timeouts_are_not_retried(): void
    {
        $this->transport->pushError('Operation timed out', 28);

        $response = $this->cpanel(['retries' => 2, 'retry_delay' => 0])->uapi('Email', 'add_pop');

        $this->assertTrue($response->failed());
        $this->assertCount(1, $this->transport->requests);
    }

    public function test_api2_calls(): void
    {
        $this->transport->push(['cpanelresult' => ['data' => [], 'event' => ['result' => 1]]]);

        $response = $this->cpanel()->api2('Cron', 'listcron');

        $request = $this->transport->last();
        $this->assertTrue($response->successful());
        $this->assertSame('https://example.com:2083/json-api/cpanel', $request['url']);
        $this->assertSame('2', $request['params']['cpanel_jsonapi_apiversion']);
        $this->assertSame('Cron', $request['params']['cpanel_jsonapi_module']);
        $this->assertSame('listcron', $request['params']['cpanel_jsonapi_func']);
        $this->assertSame('exampleuser', $request['params']['cpanel_jsonapi_user']);
    }

    public function test_classic_methods_return_the_v1_array_shape(): void
    {
        $this->transport->push(self::uapiOk(['database' => 'exampleuser_app']));

        $result = $this->cpanel()->createDatabase('exampleuser_app');

        $this->assertIsArray($result);
        $this->assertSame('success', $result['status']);
        $this->assertSame('exampleuser_app', $result['data']->data->database);
        $this->assertSame('https://example.com:2083/execute/Mysql/create_database', $result['inputs']['url']);
        $this->assertSame(['name' => 'exampleuser_app'], $this->transport->last()['params']);
        $this->assertStringNotContainsString('CPTOKEN', json_encode($result));
    }

    public function test_classic_methods_report_failures_without_throwing(): void
    {
        $this->transport->push(self::uapiError('Database exists'));

        $result = $this->cpanel()->throwOnError()->callUAPI('Mysql', 'create_database', ['name' => 'x']);

        $this->assertSame('failed', $result['status']);
        $this->assertSame(['Database exists'], $result['errors']);
    }

    public function test_classic_methods_map_to_the_same_endpoints_as_v1(): void
    {
        $cpanel = $this->cpanel();
        $calls = [
            ['getCpanelDiskQuotaInfo', [], 'Quota/get_local_quota_info'],
            ['getCpanelStatsBarStats', ['diskusage'], 'StatsBar/get_stats'],
            ['createPopEmailAccount', ['a@example.com', 'pw'], 'Email/add_pop'],
            ['getPopEmailCount', [], 'Email/count_pops'],
            ['deleteHeldMessages', ['a@example.com'], 'Email/delete_held_messages'],
            ['deletePopEmailAccount', ['a@example.com'], 'Email/delete_pop'],
            ['dispatchClientSettings', ['a@example.com', 'a'], 'Email/dispatch_client_settings'],
            ['editMailboxQuota', ['a', 'example.com', 100], 'Email/edit_pop_quota'],
            ['createSubDomain', ['blog', 'example.com', 'public_html/blog'], 'SubDomain/addsubdomain'],
            ['deleteDatabase', ['db'], 'Mysql/delete_database'],
            ['listDatabases', [], 'Mysql/list_databases'],
            ['createDatabaseUser', ['u', 'p'], 'Mysql/create_user'],
            ['deleteDatabaseUser', ['u'], 'Mysql/delete_user'],
            ['setAllPrivilegesOnDatabase', ['u', 'db'], 'Mysql/set_privileges_on_database'],
            ['CpanelApi', ['Email', 'list_pops'], 'Email/list_pops'],
        ];

        foreach ($calls as [$method, $args, $endpoint]) {
            $result = $cpanel->{$method}(...$args);
            $this->assertSame('success', $result['status'], $method);
            $this->assertStringEndsWith('/execute/'.$endpoint, $this->transport->last()['url'], $method);
        }
    }

    public function test_debug_output_hides_credentials(): void
    {
        $dump = print_r($this->cpanel(), true);

        $this->assertStringNotContainsString('CPTOKEN', $dump);
        $this->assertStringContainsString('********', $dump);
    }
}
