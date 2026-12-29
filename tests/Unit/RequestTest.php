<?php

namespace AnuCrud\Tests\Unit;

use AnuCrud\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

class RequestTest extends TestCase {
    private $originalServer;

    protected function setUp(): void {
        $this->originalServer = $_SERVER;
    }

    protected function tearDown(): void {
        $_SERVER = $this->originalServer;
    }

    private function createRequest($uri, $method = 'GET') {
        $_SERVER['REQUEST_METHOD'] = $method;
        $_SERVER['REQUEST_URI'] = $uri;
        $_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';

        return new Request;
    }

    public static function paths() {
        return [
            'root' => ['/app/', '/', '/', []],
            'list' => ['/app/forms', '/forms', '/forms', []],
            'item' => ['/app/forms/12', '/forms/12', '/forms/:forms', ['12']],
            'sub-list' => ['/app/patterns/7/variants', '/patterns/7/variants', '/patterns/:patterns/variants', ['7']],
            'sub-item' => [
                '/app/patterns/7/variants/9',
                '/patterns/7/variants/9',
                '/patterns/:patterns/variants/:variants',
                ['7', '9']
            ],
            'repeated slashes' => ['/app//forms//12/', '/forms/12', '/forms/:forms', ['12']]
        ];
    }

    #[DataProvider('paths')]
    public function testPath($uri, $requestUri, $schema, $values) {
        $request = $this->createRequest($uri);

        $this->assertSame($requestUri, $request->requestUri);
        $this->assertSame($schema, $request->requestUriSchema);
        $this->assertSame($values, array_column($request->urlParams, 'value'));
    }

    #[Group('CRUD-08')]
    public function testBaseUriInsideThePathIsKept() {
        $this->assertSame('/forms/app', $this->createRequest('/app/forms/app')->requestUri);
        $this->assertSame('/app', $this->createRequest('/app/app')->requestUri);
    }

    public static function decodedPathValues() {
        return [
            'space' => ['a%20b', 'a b'],
            'accent' => ['Kancs%C3%B3', 'Kancsó'],
            'plus' => ['a+b', 'a+b'],
            'encoded slash' => ['a%2Fb', 'a/b'],
            'decoded once' => ['%2541', '%41']
        ];
    }

    #[Group('CRUD-03')]
    #[DataProvider('decodedPathValues')]
    public function testPathValueIsDecoded($segment, $expected) {
        $request = $this->createRequest("/app/forms/$segment");

        $this->assertSame('/forms/:forms', $request->requestUriSchema);
        $this->assertSame([$expected], array_column($request->urlParams, 'value'));
    }

    public static function plainQueries() {
        return [
            'no query' => ['', []],
            'two parameters' => ['?page=0&limit=10', ['page' => '0', 'limit' => '10']],
            'equals sign in the value' => ['?a=b=c', ['a' => 'b=c']]
        ];
    }

    #[DataProvider('plainQueries')]
    public function testQuery($query, $expected) {
        $this->assertSame($expected, $this->createRequest("/app/forms$query")->getUrlQueryParams());
    }

    public static function queriesWithSeparators() {
        return [
            'slash' => ['/app/forms?url=mintak/grafikak', '/forms', ['url' => 'mintak/grafikak']],
            'second question mark' => ['/app/forms?a=x?y', '/forms', ['a' => 'x?y']],
            'slash after a dynamic route' => ['/app/forms/12?a=1/2', '/forms/:forms', ['a' => '1/2']]
        ];
    }

    #[Group('CRUD-02')]
    #[DataProvider('queriesWithSeparators')]
    public function testSeparatorInQueryValue($uri, $schema, $expected) {
        $request = $this->createRequest($uri);

        $this->assertSame($schema, $request->requestUriSchema);
        $this->assertSame($expected, $request->getUrlQueryParams());
    }

    public static function encodedQueries() {
        return [
            'accent' => ['?name=Kancs%C3%B3', ['name' => 'Kancsó']],
            'encoded separators' => ['?a=x%26b%3D2', ['a' => 'x&b=2']],
            'plus' => ['?a=x+y', ['a' => 'x y']],
            'decoded once' => ['?a=%2541', ['a' => '%41']],
            'name' => ['?a%20b=1', ['a b' => '1']]
        ];
    }

    #[Group('CRUD-03')]
    #[DataProvider('encodedQueries')]
    public function testQueryIsDecoded($query, $expected) {
        $this->assertSame($expected, $this->createRequest("/app/forms$query")->getUrlQueryParams());
    }

    public static function incompleteQueries() {
        return [
            'no equals sign' => ['?aktiv', ['aktiv' => '']],
            'empty value' => ['?aktiv=', ['aktiv' => '']],
            'only a question mark' => ['?', []],
            'only a separator' => ['?&', []],
            'separator at the end' => ['?a=1&', ['a' => '1']]
        ];
    }

    #[Group('CRUD-04')]
    #[DataProvider('incompleteQueries')]
    public function testIncompleteQuery($query, $expected) {
        $this->assertSame($expected, $this->createRequest("/app/forms$query")->getUrlQueryParams());
    }

    public static function specialCharacters() {
        return [
            'apostrophe' => ["O'Neil"],
            'double quote' => ['a"b'],
            'angle brackets' => ['<b>'],
            'HTML entity' => ['&lt;']
        ];
    }

    #[Group('CRUD-26')]
    #[DataProvider('specialCharacters')]
    public function testValueIsNotEscaped($value) {
        $encoded = rawurlencode($value);
        $request = $this->createRequest("/app/forms/$encoded?a=$encoded");

        $this->assertSame([$value], array_column($request->urlParams, 'value'));
        $this->assertSame(['a' => $value], $request->getUrlQueryParams());
    }

    #[Group('CRUD-26')]
    public function testUnencodedSpecialCharactersAreNotEscaped() {
        $request = $this->createRequest("/app/forms/O'Neil?a=x'y&b=<\"2\">");

        $this->assertSame("/forms/O'Neil", $request->requestUri);
        $this->assertSame(["O'Neil"], array_column($request->urlParams, 'value'));
        $this->assertSame(['a' => "x'y", 'b' => '<"2">'], $request->getUrlQueryParams());
    }

    #[Group('CRUD-01')]
    public function testServerValue() {
        $request = $this->createRequest('/app/forms');

        $this->assertSame('/app/forms', $request->getServerValue('REQUEST_URI'));
        $this->assertNull($request->getServerValue('NOT_SET'));
        $this->assertSame('default', $request->getServerValue('NOT_SET', 'default'));
    }
}
