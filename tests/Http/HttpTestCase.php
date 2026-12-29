<?php

namespace AnuCrud\Tests\Http;

use PHPUnit\Framework\TestCase;
use RuntimeException;

abstract class HttpTestCase extends TestCase {
    private static $server;
    private static $port;
    private static $logFile;

    public static function setUpBeforeClass(): void {
        self::$logFile = tempnam(sys_get_temp_dir(), 'anu');
        self::$port = self::findFreePort();
        self::$server = proc_open(array_merge([
            PHP_BINARY,
            '-d', 'error_reporting=-1',
            '-d', 'display_errors=1',
            '-d', 'html_errors=0',
            '-d', 'log_errors=1',
            '-d', 'output_buffering=0',
            '-d', 'error_log=' . self::$logFile,
            '-S', '127.0.0.1:' . self::$port
        ], static::serverArguments()), [['null'], ['null'], ['null']], $pipes);

        self::waitForServer();
    }

    protected static function serverArguments() {
        return [__DIR__ . '/../fixtures/app.php'];
    }

    protected static function baseUrl() {
        return 'http://127.0.0.1:' . self::$port;
    }

    public static function tearDownAfterClass(): void {
        self::stopServer();
        unlink(self::$logFile);
    }

    protected function setUp(): void {
        $this->clearLog();
    }

    protected function clearLog() {
        file_put_contents(self::$logFile, '');
    }

    private static function findFreePort() {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $address = stream_socket_get_name($socket, false);
        fclose($socket);

        return (int) substr($address, strrpos($address, ':') + 1);
    }

    private static function waitForServer() {
        $deadline = microtime(true) + 10;

        while(microtime(true) < $deadline) {
            $connection = @fsockopen('127.0.0.1', self::$port, $errorCode, $errorMessage, 1);

            if($connection) {
                fclose($connection);

                return;
            }

            usleep(50000);
        }

        self::stopServer();

        throw new RuntimeException('The test server did not start');
    }

    private static function stopServer() {
        proc_terminate(self::$server);
        proc_close(self::$server);
    }

    protected function send($method, $path, $body = '', $headers = []) {
        $headerLines = ['Connection: close'];

        foreach($headers as $name => $value) {
            $headerLines[] = "$name: $value";
        }

        $stream = fopen(static::baseUrl() . $path, 'r', false, stream_context_create([
            'http' => [
                'method' => $method,
                'header' => $headerLines,
                'content' => $body,
                'ignore_errors' => true,
                'follow_location' => 0,
                'timeout' => 10
            ]
        ]));

        $responseLines = stream_get_meta_data($stream)['wrapper_data'];
        $responseBody = stream_get_contents($stream);
        fclose($stream);

        $responseHeaders = [];

        foreach(array_slice($responseLines, 1) as $line) {
            list($name, $value) = explode(':', $line, 2);
            $responseHeaders[strtolower($name)] = trim($value);
        }

        return [
            'status' => (int) explode(' ', $responseLines[0])[1],
            'headers' => $responseHeaders,
            'body' => $responseBody
        ];
    }

    protected function sendJson($method, $path, $body) {
        return $this->send($method, $path, $body, ['Content-Type' => 'application/json']);
    }

    protected function sendForm($path, $fields, $files = []) {
        $boundary = 'anu-crud-test';
        $body = '';

        foreach($fields as $name => $value) {
            $body .= "--$boundary\r\nContent-Disposition: form-data; name=\"$name\"\r\n\r\n$value\r\n";
        }

        foreach($files as $name => $content) {
            $body .= "--$boundary\r\nContent-Disposition: form-data; name=\"$name\"; filename=\"$name.txt\"\r\n";
            $body .= "Content-Type: text/plain\r\n\r\n$content\r\n";
        }

        return $this->send('POST', $path, "$body--$boundary--\r\n", [
            'Content-Type' => "multipart/form-data; boundary=$boundary"
        ]);
    }

    protected function readLog() {
        return file_get_contents(self::$logFile);
    }

    protected function assertHandled($handler, $response) {
        $this->assertSame(200, $response['status'], $response['body']);
        $this->assertJson($response['body']);

        $data = json_decode($response['body'], true);
        $this->assertSame($handler, $data['handler']);

        return $data;
    }

    protected function assertError($status, $code, $response) {
        $this->assertSame($status, $response['status'], $response['body']);
        $this->assertStringStartsWith('application/json', $response['headers']['content-type']);
        $this->assertJson($response['body']);

        $data = json_decode($response['body'], true);
        $this->assertSame(['error'], array_keys($data));
        $this->assertSame($code, $data['error']['code']);
        $this->assertNotEmpty($data['error']['message']);
    }

    protected function assertNoHandlerRan() {
        $this->assertStringNotContainsString('HANDLER RAN', $this->readLog());
    }
}
