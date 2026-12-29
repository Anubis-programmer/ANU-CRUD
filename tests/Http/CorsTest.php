<?php

namespace AnuCrud\Tests\Http;

use PHPUnit\Framework\Attributes\Group;

#[Group('CRUD-14')]
class CorsTest extends HttpTestCase {
    private function assertNoCorsHeader($response) {
        foreach(array_keys($response['headers']) as $name) {
            $this->assertStringStartsNotWith('access-control-', $name);
        }
    }

    private function sendWithCors($method, $path, $origin, $headers = []) {
        return $this->send($method, $path, '', ['X-Scenario' => 'cors', 'Origin' => $origin] + $headers);
    }

    public function testNoCorsHeaderWithoutConfiguration() {
        foreach(['GET', 'OPTIONS'] as $method) {
            $this->assertNoCorsHeader($this->send($method, '/app/forms', '', ['Origin' => 'https://allowed.example']));
        }
    }

    public function testListedOriginIsReturned() {
        foreach(['https://allowed.example', 'http://localhost:3000'] as $origin) {
            $response = $this->sendWithCors('GET', '/app/forms', $origin);

            $this->assertHandled('GET /forms', $response);
            $this->assertSame($origin, $response['headers']['access-control-allow-origin']);
            $this->assertSame('Origin', $response['headers']['vary']);
        }
    }

    public function testUnlistedOriginGetsNoCorsHeader() {
        foreach(['https://other.example', 'https://allowed.example.other.example'] as $origin) {
            $this->assertNoCorsHeader($this->sendWithCors('GET', '/app/forms', $origin));
            $this->assertNoCorsHeader($this->sendWithCors('OPTIONS', '/app/forms', $origin));
        }
    }

    public function testErrorResponseHasCorsHeader() {
        $response = $this->sendWithCors('GET', '/app/exception', 'https://allowed.example');

        $this->assertError(500, 'internal_error', $response);
        $this->assertSame('https://allowed.example', $response['headers']['access-control-allow-origin']);
    }

    public function testOptionsOnKnownRoute() {
        $response = $this->send('OPTIONS', '/app/forms');

        $this->assertSame(204, $response['status']);
        $this->assertSame('GET, HEAD, POST, OPTIONS', $response['headers']['allow']);
        $this->assertSame('', $response['body']);
        $this->assertNoHandlerRan();
    }

    public function testOptionsOnUnknownRouteReturns404() {
        $this->assertError(404, 'not_found', $this->send('OPTIONS', '/app/nope'));
    }

    public function testPreflightOfListedOrigin() {
        $response = $this->sendWithCors('OPTIONS', '/app/forms', 'https://allowed.example', [
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'content-type'
        ]);

        $this->assertSame(204, $response['status']);
        $this->assertSame('https://allowed.example', $response['headers']['access-control-allow-origin']);
        $this->assertSame('GET, HEAD, POST, OPTIONS', $response['headers']['access-control-allow-methods']);
        $this->assertSame('content-type', $response['headers']['access-control-allow-headers']);
    }

    #[Group('cors-credentials')]
    public function testCredentialsAreAllowedForListedOrigin() {
        foreach(['GET', 'OPTIONS'] as $method) {
            $response = $this->send($method, '/app/forms', '', [
                'X-Scenario' => 'cors-credentials',
                'Origin' => 'https://allowed.example'
            ]);

            $this->assertSame('https://allowed.example', $response['headers']['access-control-allow-origin']);
            $this->assertSame('true', $response['headers']['access-control-allow-credentials']);
        }
    }

    #[Group('cors-credentials')]
    public function testCredentialsAreNotAllowedForUnlistedOrigin() {
        $this->assertNoCorsHeader($this->send('GET', '/app/forms', '', [
            'X-Scenario' => 'cors-credentials',
            'Origin' => 'https://other.example'
        ]));
    }

    #[Group('cors-credentials')]
    public function testCredentialsAreNotAllowedByDefault() {
        $response = $this->sendWithCors('GET', '/app/forms', 'https://allowed.example');

        $this->assertArrayNotHasKey('access-control-allow-credentials', $response['headers']);
    }
}
