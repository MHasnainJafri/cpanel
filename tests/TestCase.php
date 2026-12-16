<?php

namespace MHasnainJafri\Cpanel\Tests;

use MHasnainJafri\Cpanel\Cpanel;
use MHasnainJafri\Cpanel\Tests\Fakes\FakeTransport;
use MHasnainJafri\Cpanel\Whm;
use PHPUnit\Framework\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** @var FakeTransport */
    protected $transport;

    protected function setUp(): void
    {
        parent::setUp();
        $this->transport = new FakeTransport();
    }

    protected function cpanel(array $options = []): Cpanel
    {
        return new Cpanel($options + [
            'host' => 'example.com',
            'username' => 'exampleuser',
            'token' => 'CPTOKEN',
            'transport' => $this->transport,
            'retries' => 0,
        ]);
    }

    protected function whm(array $options = []): Whm
    {
        return new Whm($options + [
            'host' => 'server.example.com',
            'token' => 'WHMTOKEN',
            'transport' => $this->transport,
            'retries' => 0,
        ]);
    }

    protected static function uapiOk($data = null): array
    {
        return ['status' => 1, 'data' => $data, 'errors' => null, 'messages' => null, 'warnings' => null, 'metadata' => []];
    }

    protected static function uapiError(string $error): array
    {
        return ['status' => 0, 'data' => null, 'errors' => [$error], 'messages' => null, 'warnings' => null, 'metadata' => []];
    }

    protected static function whmOk($data = null): array
    {
        return ['metadata' => ['result' => 1, 'reason' => 'OK', 'version' => 1], 'data' => $data];
    }

    protected static function whmError(string $reason): array
    {
        return ['metadata' => ['result' => 0, 'reason' => $reason, 'version' => 1]];
    }
}
