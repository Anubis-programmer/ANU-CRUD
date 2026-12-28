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
}
