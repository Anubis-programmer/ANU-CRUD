<?php

namespace AnuCrud\Tests\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[Group('CRUD-21')]
class BeforeHookTest extends HttpTestCase {
    private function sendWithHooks($method, $path, $body = '') {
        return $this->send($method, $path, $body, ['X-Scenario' => 'hooks', 'Content-Type' => 'application/json']);
    }

    private function readHookCalls() {
        preg_match_all('/HOOK (.*)/', $this->readLog(), $matches);

        return array_map('trim', $matches[1]);
    }

    public function testHooksRunInOrderBeforeTheHandler() {
        $this->assertHandled('GET /forms', $this->sendWithHooks('GET', '/app/forms'));
        $this->assertSame(['first: GET /forms', 'second: GET /forms'], $this->readHookCalls());
        $this->assertMatchesRegularExpression('/HOOK second.*HANDLER RAN/s', $this->readLog());
    }

    public function testResponseStopsTheRemainingHooksAndTheHandler() {
        $response = $this->sendWithHooks('GET', '/app/forms/12?first=stop');

        $this->assertSame(403, $response['status']);
        $this->assertSame('{"stoppedBy":"first","urlParams":{"forms":"12"}}', $response['body']);
        $this->assertSame(['first: GET /forms/:forms'], $this->readHookCalls());
        $this->assertNoHandlerRan();
    }

    public function testExceptionReturns500AndStopsTheHandler() {
        $response = $this->sendWithHooks('GET', '/app/forms?first=throw');

        $this->assertError(500, 'internal_error', $response);
        $this->assertStringNotContainsString('secret', $response['body']);
        $this->assertStringContainsString('secret detail', $this->readLog());
        $this->assertCount(1, $this->readHookCalls());
        $this->assertNoHandlerRan();
    }

    public static function matchedRoutes() {
        return [
            'dynamic' => ['PUT', '/app/forms/12', 'PUT /forms/:forms'],
            'exact in place of a dynamic one' => ['GET', '/app/forms/new', 'GET /forms/new'],
            'two levels' => ['GET', '/app/patterns/7/variants/9', 'GET /patterns/:patterns/variants/:variants']
        ];
    }

    #[DataProvider('matchedRoutes')]
    public function testHookReceivesTheMethodAndTheMatchedRoute($method, $path, $expected) {
        $this->sendWithHooks($method, $path);

        $this->assertSame(["first: $expected", "second: $expected"], $this->readHookCalls());
    }

    #[Group('final-review')]
    public function testHookSeesHeadAsGet() {
        $response = $this->sendWithHooks('HEAD', '/app/forms?first=stop');

        $this->assertSame(403, $response['status']);
        $this->assertSame(['first: GET /forms'], $this->readHookCalls());
        $this->assertNoHandlerRan();
    }

    public function testHooksRunBeforeTheBodyCheck() {
        $this->assertError(400, 'invalid_body', $this->sendWithHooks('POST', '/app/forms', '{bad'));
        $this->assertCount(2, $this->readHookCalls());
        $this->assertNoHandlerRan();
    }

    public function testHooksDoNotRunWithoutAMatchedRoute() {
        $this->assertError(404, 'not_found', $this->sendWithHooks('GET', '/app/nope'));
        $this->assertError(405, 'method_not_allowed', $this->sendWithHooks('DELETE', '/app/forms'));
        $this->assertSame(204, $this->sendWithHooks('OPTIONS', '/app/forms')['status']);
        $this->assertSame([], $this->readHookCalls());
    }

    public function testDenyByDefault() {
        $headers = ['X-Scenario' => 'deny-by-default'];

        $this->assertHandled('GET /forms', $this->send('GET', '/app/forms', '', $headers));
        $this->clearLog();

        foreach(['/app/forms/12', '/app/forms/new', '/app/exception'] as $path) {
            $this->assertError(403, 'forbidden', $this->send('GET', $path, '', $headers));
        }

        $this->assertError(403, 'forbidden', $this->send('DELETE', '/app/forms/12', '', $headers));
        $this->assertNoHandlerRan();
    }
}
