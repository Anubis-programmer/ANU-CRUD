<?php

namespace AnuCrud\Tests\Http;

use PHPUnit\Framework\Attributes\Group;

class RunTest extends HttpTestCase {
    #[Group('CRUD-09')]
    public function testNoHandlerRunsAfterExit() {
        $response = $this->send('GET', '/app/forms', '', ['X-Scenario' => 'exit']);

        $this->assertSame('denied', $response['body']);
        $this->assertNoHandlerRan();
    }

    #[Group('CRUD-09')]
    public function testNoHandlerRunsWithoutRun() {
        $response = $this->send('GET', '/app/forms', '', ['X-Scenario' => 'no-run']);

        $this->assertSame('', $response['body']);
        $this->assertNoHandlerRan();
    }

    #[Group('CRUD-09')]
    public function testSecondRunDoesNothing() {
        $this->assertHandled('GET /forms', $this->send('GET', '/app/forms', '', ['X-Scenario' => 'run-twice']));
        $this->assertSame(1, substr_count($this->readLog(), 'HANDLER RAN'));
    }

    #[Group('CRUD-09')]
    public function testAppFileHandlesTheRequest() {
        $this->assertError(404, 'not_found', $this->send('GET', '/app/nope', '', ['X-Scenario' => 'real-app']));
    }
}
