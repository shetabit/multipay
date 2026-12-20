<?php

namespace Shetabit\Multipay\Tests;

use GuzzleHttp\Psr7\ServerRequest;
use Shetabit\Multipay\Request;

class RequestTest extends TestCase
{
    public function testInputReadsTheBodyBeforeTheQueryString(): void
    {
        $request = new Request(['id' => 'from-query', 'page' => '2'], ['id' => 'from-body', 'empty' => '']);

        $this->assertSame('from-body', $request->input('id'));
        $this->assertSame('2', $request->input('page'));
        $this->assertSame('', $request->input('empty'));
    }

    public function testPostAndGetReadTheirOwnPartOnly(): void
    {
        $request = new Request(['id' => 'from-query'], ['id' => 'from-body', 'status' => 'OK']);

        $this->assertSame('from-body', $request->post('id'));
        $this->assertSame('from-query', $request->get('id'));
        $this->assertNull($request->get('status'));
        $this->assertSame(['id' => 'from-body', 'status' => 'OK'], $request->postData());
    }

    public function testMissingFieldsAreNull(): void
    {
        $request = new Request();

        $this->assertNull($request->input('missing'));
        $this->assertNull($request->post('missing'));
        $this->assertNull($request->get('missing'));
        $this->assertSame([], $request->postData());
    }

    public function testItReadsTheSuperGlobals(): void
    {
        $_GET = ['id' => 'from-query'];
        $_POST = ['status' => 'OK'];

        $request = Request::fromGlobals();

        $this->assertSame('from-query', $request->get('id'));
        $this->assertSame('OK', $request->post('status'));
    }

    public function testItReadsAPsrRequest(): void
    {
        $request = Request::fromPsr(
            new ServerRequest('POST', '/callback')
                ->withQueryParams(['id' => 'from-query'])
                ->withParsedBody(['status' => 'OK'])
        );

        $this->assertSame('from-query', $request->get('id'));
        $this->assertSame('OK', $request->post('status'));
    }

    public function testThePsrRequestMayHaveNoBodyOrAnObjectForIt(): void
    {
        $this->assertSame([], Request::fromPsr(new ServerRequest('GET', '/callback'))->postData());
        $this->assertSame(
            'OK',
            Request::fromPsr(new ServerRequest('POST', '/callback')->withParsedBody((object) ['status' => 'OK']))
                ->post('status')
        );
    }
}
