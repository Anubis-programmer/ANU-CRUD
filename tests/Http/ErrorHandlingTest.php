<?php

namespace AnuCrud\Tests\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

class ErrorHandlingTest extends HttpTestCase {
    public static function failingRoutes() {
        return [
            'exception' => ['/app/exception', 'secret detail'],
            'PHP error' => ['/app/error', 'undefined_secret_function']
        ];
    }

    #[Group('CRUD-06')]
    #[DataProvider('failingRoutes')]
    public function testFailingHandlerReturns500AndOnlyLogsTheDetails($path, $detail) {
        $response = $this->send('GET', $path);

        $this->assertError(500, 'internal_error', $response);
        $this->assertSame(
            '{"error":{"code":"internal_error","message":"Internal server error"}}',
            $response['body']
        );
        $this->assertStringContainsString($detail, $this->readLog());
    }

    public static function failingAppFiles() {
        return [
            'exception' => ['exception-in-app', 'secret detail'],
            'unsupported method' => ['unsupported-method', 'Router::gte() is not a supported HTTP method']
        ];
    }

    #[Group('final-review')]
    #[DataProvider('failingAppFiles')]
    public function testExceptionInAppFileReturns500($scenario, $detail) {
        $response = $this->send('GET', '/app/forms', '', ['X-Scenario' => $scenario]);

        $this->assertError(500, 'internal_error', $response);
        $this->assertSame(
            '{"error":{"code":"internal_error","message":"Internal server error"}}',
            $response['body']
        );
        $this->assertStringContainsString($detail, $this->readLog());
        $this->assertNoHandlerRan();
    }

    #[Group('final-review')]
    public function testInvalidUtf8Returns500WithThrowOnError() {
        $this->assertError(500, 'internal_error', $this->send('GET', '/app/forms?a=%FF'));
        $this->assertStringContainsString('JsonException', $this->readLog());
    }
}
