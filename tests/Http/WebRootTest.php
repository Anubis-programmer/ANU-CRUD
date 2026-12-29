<?php

namespace AnuCrud\Tests\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[Group('CRUD-28')]
class WebRootTest extends HttpTestCase {
    private const PROJECT_FILES = [
        'public/app.php' => 'public_html/app.php',
        'public/index.php' => 'public_html/index.php',
        'config.php' => 'config.php',
        'core/Request.php' => 'core/Request.php',
        'core/RequestInterface.php' => 'core/RequestInterface.php',
        'core/Router.php' => 'core/Router.php',
        'composer.json' => 'composer.json'
    ];

    private static $projectPath;

    public static function setUpBeforeClass(): void {
        self::$projectPath = sys_get_temp_dir() . '/anu-crud-' . bin2hex(random_bytes(8));
        mkdir(self::$projectPath . '/public_html', 0700, true);
        mkdir(self::$projectPath . '/core');
        mkdir(self::$projectPath . '/vendor');

        foreach(self::PROJECT_FILES as $source => $target) {
            copy(__DIR__ . '/../../' . $source, self::$projectPath . '/' . $target);
        }

        file_put_contents(
            self::$projectPath . '/vendor/autoload.php',
            '<?php require ' . var_export(realpath(__DIR__ . '/../../vendor/autoload.php'), true) . ';'
        );

        parent::setUpBeforeClass();
    }

    protected static function serverArguments() {
        return ['-t', self::$projectPath . '/public_html'];
    }

    public static function tearDownAfterClass(): void {
        parent::tearDownAfterClass();

        foreach(self::PROJECT_FILES as $target) {
            unlink(self::$projectPath . '/' . $target);
        }

        unlink(self::$projectPath . '/vendor/autoload.php');
        rmdir(self::$projectPath . '/vendor');
        rmdir(self::$projectPath . '/public_html');
        rmdir(self::$projectPath . '/core');
        rmdir(self::$projectPath);
    }

    public function testAppFileFindsTheProjectFromARenamedWebRoot() {
        $this->assertError(404, 'not_found', $this->send('GET', '/app.php'));
        $this->assertSame('', $this->readLog());
    }

    public function testIndexFileIsServedFromARenamedWebRoot() {
        $response = $this->send('GET', '/');

        $this->assertSame(200, $response['status']);
        $this->assertStringContainsString('It works!', $response['body']);
    }

    #[DataProvider('pathsOutsideTheWebRoot')]
    public function testFilesOutsideTheWebRootAreNotServed($path) {
        $response = $this->send('GET', $path);

        if($response['status'] !== 404) {
            $this->assertStringContainsString('<title>ANU-CRUD</title>', $response['body']);
        }

        $this->assertStringNotContainsString('ANU-CRUD PHP framework', $response['body']);
    }

    public static function pathsOutsideTheWebRoot() {
        return [
            ['/composer.json'],
            ['/config.php'],
            ['/core/Router.php'],
            ['/../composer.json'],
            ['/../config.php'],
            ['/../core/Router.php'],
            ['/%2e%2e/composer.json']
        ];
    }
}
