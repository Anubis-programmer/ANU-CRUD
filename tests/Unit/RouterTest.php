<?php

namespace AnuCrud\Tests\Unit;

use AnuCrud\Request;
use AnuCrud\Router;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

class RouterTest extends TestCase {
    private $originalServer;

    protected function setUp(): void {
        $this->originalServer = $_SERVER;
    }

    protected function tearDown(): void {
        $_SERVER = $this->originalServer;
        restore_exception_handler();
    }

    #[Group('CRUD-21')]
    public function testLowercaseMethodDoesNotReachTheHandler() {
        $_SERVER['REQUEST_METHOD'] = 'put';
        $_SERVER['REQUEST_URI'] = '/app/forms/12';
        $handlerRan = false;

        $router = new Router(new Request);
        $router->put('/forms/:forms', function() use (&$handlerRan) {
            $handlerRan = true;
        });

        $this->expectOutputRegex('/method_not_allowed/');
        $router->run();
        $this->assertFalse($handlerRan);
    }
}
