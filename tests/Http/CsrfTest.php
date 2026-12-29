<?php

namespace AnuCrud\Tests\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[Group('csrf')]
class CsrfTest extends HttpTestCase {
    private function sendFrom($origin, $method = 'POST', $path = '/app/forms', $headers = []) {
        return $this->send($method, $path, '', ['Origin' => $origin] + $headers);
    }

    public static function changingRequests() {
        return [
            ['POST', '/app/forms'],
            ['PUT', '/app/forms/12'],
            ['PATCH', '/app/forms/12'],
            ['DELETE', '/app/forms/12']
        ];
    }

    #[DataProvider('changingRequests')]
    public function testOtherOriginIsRefused($method, $path) {
        $this->assertError(403, 'origin_not_allowed', $this->sendFrom('https://other.example', $method, $path));
        $this->assertNoHandlerRan();
    }

    #[DataProvider('changingRequests')]
    public function testRequestWithoutOriginIsHandled($method, $path) {
        $this->assertSame(200, $this->send($method, $path)['status']);
    }

    public static function forgedOrigins() {
        return [
            'sandboxed page' => ['null'],
            'host as a prefix' => ['http://my-app.example.other.example'],
            'host as a suffix' => ['http://other-my-app.example'],
            'other port' => ['http://my-app.example:8080'],
            'host without a scheme' => ['my-app.example']
        ];
    }

    #[DataProvider('forgedOrigins')]
    public function testSimilarOriginIsRefused($origin) {
        $response = $this->sendFrom($origin, 'POST', '/app/forms', ['Host' => 'my-app.example']);

        $this->assertError(403, 'origin_not_allowed', $response);
        $this->assertNoHandlerRan();
    }

    public function testOwnOriginIsHandled() {
        foreach(['http://my-app.example', 'https://my-app.example'] as $origin) {
            $response = $this->sendFrom($origin, 'POST', '/app/forms', ['Host' => 'my-app.example']);

            $this->assertHandled('POST /forms', $response);
        }
    }

    public function testOwnOriginBehindAProxyIsHandled() {
        $response = $this->sendFrom('https://my-app.example', 'POST', '/app/forms', ['Sec-Fetch-Site' => 'same-origin']);

        $this->assertHandled('POST /forms', $response);
    }

    public function testOtherSubdomainIsRefused() {
        $response = $this->sendFrom('https://blog.my-app.example', 'POST', '/app/forms', ['Sec-Fetch-Site' => 'same-site']);

        $this->assertError(403, 'origin_not_allowed', $response);
    }

    public function testGetFromOtherOriginIsHandled() {
        $this->assertHandled('GET /forms', $this->sendFrom('https://other.example', 'GET'));
    }

    public function testProtectionIsOffWithoutTheSetting() {
        $response = $this->sendFrom('https://other.example', 'POST', '/app/forms', ['X-Scenario' => 'cors']);

        $this->assertHandled('POST /forms', $response);
    }

    public function testCredentialsTurnTheProtectionOn() {
        $response = $this->sendFrom('https://other.example', 'POST', '/app/forms', ['X-Scenario' => 'cors-credentials']);

        $this->assertError(403, 'origin_not_allowed', $response);
        $this->assertStringNotContainsString('HOOK', $this->readLog());
        $this->assertNoHandlerRan();
    }

    public function testListedOriginIsHandled() {
        $response = $this->sendFrom('https://allowed.example', 'POST', '/app/forms', ['X-Scenario' => 'cors-credentials']);

        $this->assertHandled('POST /forms', $response);
    }
}
