<?php

namespace AnuCrud\Tests\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[Group('CRUD-29')]
class ApacheTest extends HttpTestCase {
    public static function setUpBeforeClass(): void {
        if(!getenv('APACHE_URL')) {
            self::markTestSkipped('APACHE_URL is not set');
        }
    }

    public static function tearDownAfterClass(): void {
    }

    protected function setUp(): void {
    }

    protected static function baseUrl() {
        return rtrim(getenv('APACHE_URL'), '/');
    }

    public static function pathValues() {
        return [
            'plain' => ['12', '12'],
            'space' => ['a%20b', 'a b'],
            'accent' => ['Kancs%C3%B3', 'Kancsó'],
            'ampersand' => ['a%26b', 'a&b'],
            'question mark' => ['a%3Fb', 'a?b'],
            'percent sign' => ['a%25b', 'a%b'],
            'plus sign' => ['a+b', 'a+b']
        ];
    }

    #[DataProvider('pathValues')]
    public function testPathValueReachesTheHandler($segment, $expected) {
        $data = $this->assertHandled('GET /forms/:forms', $this->send('GET', "/app/forms/$segment"));

        $this->assertSame(['forms' => $expected], $data['urlParams']);
        $this->assertSame([], $data['query']);
    }

    public function testQueryReachesTheHandler() {
        $data = $this->assertHandled('GET /forms/:forms', $this->send('GET', '/app/forms/a%20b?a=1&q=x%20y'));

        $this->assertSame(['forms' => 'a b'], $data['urlParams']);
        $this->assertSame(['a' => '1', 'q' => 'x y'], $data['query']);
    }

    public function testBodyReachesTheHandler() {
        $data = $this->assertHandled('PUT /forms/:forms', $this->sendJson('PUT', '/app/forms/a%20b', '{"a":1}'));

        $this->assertSame(['a' => 1], $data['body']);
    }

    public function testEncodedSlashIsRefusedByDefault() {
        $response = $this->send('GET', '/app/forms/a%2Fb');

        $this->assertSame(404, $response['status']);
        $this->assertStringNotContainsString('not_found', $response['body']);
    }

    #[DataProvider('uiPaths')]
    public function testOtherPathsReachTheIndexFile($path) {
        $response = $this->send('GET', $path);

        $this->assertSame(200, $response['status']);
        $this->assertStringContainsString('<title>ANU-CRUD</title>', $response['body']);
    }

    public static function uiPaths() {
        return [['/'], ['/about'], ['/about/a%20b'], ['/APP/forms'], ['/composer.json']];
    }
}
