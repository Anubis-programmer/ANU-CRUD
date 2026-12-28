<?php

namespace AnuCrud\Tests\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

class RoutingTest extends HttpTestCase {
    public static function supportedMethods() {
        return [
            'GET' => ['GET', '/app/forms', 'GET /forms'],
            'POST' => ['POST', '/app/forms', 'POST /forms'],
            'PUT' => ['PUT', '/app/forms/12', 'PUT /forms/:forms'],
            'PATCH' => ['PATCH', '/app/forms/12', 'PATCH /forms/:forms'],
            'DELETE' => ['DELETE', '/app/forms/12', 'DELETE /forms/:forms']
        ];
    }

    #[Group('CRUD-01')]
    #[DataProvider('supportedMethods')]
    public function testSupportedMethodReachesItsHandlerWithoutPhpMessages($method, $path, $handler) {
        $this->assertHandled($handler, $this->send($method, $path));
        $this->assertStringNotContainsString('PHP ', $this->readLog());
    }

    #[Group('CRUD-01')]
    public function testHandlerReadsServerValue() {
        $response = $this->send('GET', '/app/server-value');

        $this->assertSame('{"method":"GET","missing":"default"}', $response['body']);
    }

    public function testExactRouteWinsOverDynamicRoute() {
        $this->assertHandled('GET /forms/new', $this->send('GET', '/app/forms/new'));
        $this->assertHandled('GET /forms/:forms', $this->send('GET', '/app/forms/12'));
    }

    public function testTwoLevelDynamicRoute() {
        $data = $this->assertHandled(
            'GET /patterns/:patterns/variants/:variants',
            $this->send('GET', '/app/patterns/7/variants/blue')
        );

        $this->assertSame(['patterns' => '7', 'variants' => 'blue'], $data['urlParams']);
    }

    public function testTrailingSlashIsIgnored() {
        $this->assertHandled('GET /forms', $this->send('GET', '/app/forms/'));
    }

    #[Group('CRUD-02')]
    public function testSlashInQueryStringDoesNotChangeTheRoute() {
        $data = $this->assertHandled('GET /forms', $this->send('GET', '/app/forms?url=mintak/grafikak'));

        $this->assertSame(['url' => 'mintak/grafikak'], $data['query']);
    }

    #[Group('CRUD-26')]
    public function testHandlerReceivesUnescapedValues() {
        $data = $this->assertHandled('GET /forms/:forms', $this->send('GET', "/app/forms/O'Neil?a=x'y&b=2"));

        $this->assertSame(['forms' => "O'Neil"], $data['urlParams']);
        $this->assertSame(['a' => "x'y", 'b' => '2'], $data['query']);
    }

    #[Group('CRUD-08')]
    public function testBaseUriIsOnlyRemovedFromTheStartOfThePath() {
        $data = $this->assertHandled('GET /forms/:forms', $this->send('GET', '/app/forms/app'));

        $this->assertSame(['forms' => 'app'], $data['urlParams']);
        $this->assertHandled('GET /app', $this->send('GET', '/app/app'));
    }

    #[Group('final-review')]
    public function testHeadRunsTheGetHandlerWithoutABody() {
        $response = $this->send('HEAD', '/app/forms/12?a=1');

        $this->assertSame(200, $response['status']);
        $this->assertStringStartsWith('application/json', $response['headers']['content-type']);
        $this->assertSame('', $response['body']);
        $this->assertStringContainsString('HANDLER RAN: GET /forms/:forms', $this->readLog());
    }

    #[Group('final-review')]
    public function testHeadOnUnknownRouteReturns404() {
        $this->assertSame(404, $this->send('HEAD', '/app/nope')['status']);
    }

    #[Group('CRUD-07')]
    public function testUnregisteredMethodReturns405WithAllow() {
        $response = $this->send('DELETE', '/app/forms');

        $this->assertError(405, 'method_not_allowed', $response);
        $this->assertSame('GET, HEAD, POST, OPTIONS', $response['headers']['allow']);
        $this->assertNoHandlerRan();
    }

    #[Group('CRUD-25')]
    public function testAllowListsPatchOnlyWhereItIsRegistered() {
        $this->assertSame(
            'GET, HEAD, PUT, PATCH, DELETE, OPTIONS',
            $this->send('POST', '/app/forms/12')['headers']['allow']
        );

        $response = $this->send('PATCH', '/app/forms');
        $this->assertError(405, 'method_not_allowed', $response);
        $this->assertSame('GET, HEAD, POST, OPTIONS', $response['headers']['allow']);
    }

    #[Group('CRUD-07')]
    public function testUnknownRouteReturns404() {
        $this->assertError(404, 'not_found', $this->send('GET', '/app/nope'));
    }
}
