<?php

namespace AnuCrud\Tests\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

class BodyTest extends HttpTestCase {
    public static function methodsWithBody() {
        return [
            'POST' => ['POST', '/app/forms', 'POST /forms'],
            'PUT' => ['PUT', '/app/forms/12', 'PUT /forms/:forms'],
            'PATCH' => ['PATCH', '/app/forms/12', 'PATCH /forms/:forms']
        ];
    }

    #[DataProvider('methodsWithBody')]
    public function testJsonBody($method, $path, $handler) {
        $data = $this->assertHandled($handler, $this->sendJson($method, $path, '{"name":"Kancsó","tags":[1,2]}'));

        $this->assertSame(['name' => 'Kancsó', 'tags' => [1, 2]], $data['body']);
    }

    #[DataProvider('methodsWithBody')]
    public function testMissingBodyIsAnEmptyArray($method, $path, $handler) {
        $data = $this->assertHandled($handler, $this->send($method, $path));

        $this->assertSame([], $data['body']);
    }

    public function testFileUploadWithData() {
        $data = $this->assertHandled(
            'POST /forms',
            $this->sendForm('/app/forms', ['data' => '{"name":"Kancsó"}'], ['image' => 'file content'])
        );

        $this->assertSame(['name' => 'Kancsó'], $data['body']);
        $this->assertSame('image.txt', $data['files']['image']['name']);
        $this->assertSame(strlen('file content'), $data['files']['image']['size']);
        $this->assertSame(UPLOAD_ERR_OK, $data['files']['image']['error']);
    }

    public function testFileUploadWithoutData() {
        $data = $this->assertHandled('POST /forms', $this->sendForm('/app/forms', [], ['image' => 'file content']));

        $this->assertSame([], $data['body']);
        $this->assertSame(['image'], array_keys($data['files']));
    }

    public static function invalidBodies() {
        return [
            'broken JSON' => ['{bad'],
            'number' => ['5'],
            'zero' => ['0'],
            'string' => ['"text"'],
            'null' => ['null']
        ];
    }

    #[Group('CRUD-05')]
    #[DataProvider('invalidBodies')]
    public function testInvalidRawBodyReturns400($body) {
        $this->assertError(400, 'invalid_body', $this->sendJson('POST', '/app/forms', $body));
        $this->assertError(400, 'invalid_body', $this->sendJson('PUT', '/app/forms/12', $body));
        $this->assertNoHandlerRan();
    }

    #[Group('CRUD-25')]
    public function testPatchReceivesTheJsonBodyLikePut() {
        $data = $this->assertHandled('PATCH /forms/:forms', $this->sendJson('PATCH', '/app/forms/12?a=1', '{"name":null}'));

        $this->assertSame(['forms' => '12'], $data['urlParams']);
        $this->assertSame(['name' => null], $data['body']);
        $this->assertNull($data['query']);
    }

    #[Group('CRUD-25')]
    #[DataProvider('invalidBodies')]
    public function testInvalidPatchBodyReturns400($body) {
        $this->assertError(400, 'invalid_body', $this->sendJson('PATCH', '/app/forms/12', $body));
        $this->assertNoHandlerRan();
    }

    #[Group('CRUD-05')]
    #[DataProvider('invalidBodies')]
    public function testInvalidDataFieldReturns400($body) {
        $this->assertError(400, 'invalid_body', $this->sendForm('/app/forms', ['data' => $body]));
        $this->assertNoHandlerRan();
    }

    public static function formBodies() {
        return [
            'form fields' => ['name=Kancso'],
            'broken JSON sent as a form' => ['{bad'],
            'JSON sent as a form' => ['{"a":1}']
        ];
    }

    #[Group('final-review')]
    #[DataProvider('formBodies')]
    public function testUrlEncodedFormWithoutDataReturns400($body) {
        $headers = ['Content-Type' => 'application/x-www-form-urlencoded'];

        $this->assertError(400, 'invalid_body', $this->send('POST', '/app/forms', $body, $headers));
        $this->assertNoHandlerRan();
    }

    #[Group('final-review')]
    public function testMultipartFormWithoutDataReturns400() {
        $response = $this->sendForm('/app/forms', ['name' => 'Kancsó'], ['image' => 'file content']);

        $this->assertError(400, 'invalid_body', $response);
        $this->assertNoHandlerRan();
    }

    #[Group('final-review')]
    public function testEmptyDataFieldIsAMissingBody() {
        $data = $this->assertHandled('POST /forms', $this->sendForm('/app/forms', ['data' => '']));

        $this->assertSame([], $data['body']);
    }
}
