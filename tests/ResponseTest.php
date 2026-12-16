<?php

namespace MHasnainJafri\Cpanel\Tests;

use MHasnainJafri\Cpanel\Exceptions\ApiException;
use MHasnainJafri\Cpanel\Http\HttpResponse;
use MHasnainJafri\Cpanel\Response;

class ResponseTest extends TestCase
{
    private function make(string $api, $body, int $status = 200): Response
    {
        return new Response($api, 'Test::fn', new HttpResponse($status, is_string($body) ? $body : json_encode($body)));
    }

    public function test_successful_uapi_response(): void
    {
        $response = $this->make(Response::UAPI, self::uapiOk([['email' => 'a@example.com'], ['email' => 'b@example.com']]));

        $this->assertTrue($response->successful());
        $this->assertTrue($response->ok());
        $this->assertFalse($response->failed());
        $this->assertSame([], $response->errors());
        $this->assertSame('a@example.com', $response->data('0.email'));
        $this->assertSame('b@example.com', $response[1]['email']);
        $this->assertSame(['a@example.com', 'b@example.com'], $response->pluck('email'));
        $this->assertSame('a@example.com', $response->first('email'));
        $this->assertCount(2, $response);
        $this->assertSame(2, iterator_count($response));
        $this->assertSame($response, $response->throw());
    }

    public function test_failed_uapi_response(): void
    {
        $response = $this->make(Response::UAPI, self::uapiError('The account already exists.'));

        $this->assertTrue($response->failed());
        $this->assertSame(['The account already exists.'], $response->errors());
        $this->assertSame('The account already exists.', $response->firstError());

        $called = false;
        $response->onError(function () use (&$called) { $called = true; });
        $this->assertTrue($called);

        try {
            $response->throw();
            $this->fail('Expected an ApiException');
        } catch (ApiException $e) {
            $this->assertSame($response, $e->response());
            $this->assertStringContainsString('The account already exists.', $e->getMessage());
            $this->assertStringContainsString('Test::fn', $e->getMessage());
        }
    }

    public function test_whm_response(): void
    {
        $ok = $this->make(Response::WHM, self::whmOk(['acct' => [['user' => 'bob']]]));
        $this->assertTrue($ok->successful());
        $this->assertSame('bob', $ok->data('acct.0.user'));

        $bad = $this->make(Response::WHM, self::whmError('Account does not exist.'));
        $this->assertTrue($bad->failed());
        $this->assertSame(['Account does not exist.'], $bad->errors());
    }

    public function test_api2_response_and_row_level_failure(): void
    {
        $ok = $this->make(Response::API2, ['cpanelresult' => ['data' => [['line' => 1]], 'event' => ['result' => 1]]]);
        $this->assertTrue($ok->successful());
        $this->assertSame(1, $ok->data('0.line'));

        $top = $this->make(Response::API2, ['cpanelresult' => ['data' => [], 'event' => ['result' => 1], 'error' => 'Boom']]);
        $this->assertTrue($top->failed());
        $this->assertSame(['Boom'], $top->errors());

        $row = $this->make(Response::API2, ['cpanelresult' => ['data' => [['result' => 0, 'reason' => 'Nope']], 'event' => ['result' => 1]]]);
        $this->assertTrue($row->failed());
        $this->assertSame(['Nope'], $row->errors());
    }

    public function test_non_json_bodies_explain_the_problem(): void
    {
        $response = $this->make(Response::UAPI, '<html><body>Access denied</body></html>', 401);

        $this->assertTrue($response->failed());
        $this->assertStringContainsString('Access denied', $response->firstError());
        $this->assertStringContainsString('HTTP 401', $response->firstError());
    }

    public function test_transport_errors(): void
    {
        $response = new Response(Response::UAPI, 'Test::fn', new HttpResponse(0, '', [], 'Could not resolve host', 6));

        $this->assertTrue($response->failed());
        $this->assertStringContainsString('Could not resolve host', $response->firstError());
    }

    public function test_responses_are_read_only(): void
    {
        $this->expectException(\LogicException::class);
        $response = $this->make(Response::UAPI, self::uapiOk(['a' => 1]));
        $response['a'] = 2;
    }

    public function test_to_array_and_json(): void
    {
        $response = $this->make(Response::UAPI, self::uapiOk(['a' => 1]));

        $this->assertSame(['a' => 1], $response->toArray()['data']);
        $this->assertSame('{"api":"uapi","endpoint":"Test::fn","successful":true,"data":{"a":1},"errors":[],"messages":[],"warnings":[],"metadata":[]}', json_encode($response));
    }
}
