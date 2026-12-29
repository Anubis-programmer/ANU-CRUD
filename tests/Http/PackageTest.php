<?php

namespace AnuCrud\Tests\Http;

use FilesystemIterator;
use PHPUnit\Framework\Attributes\Group;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

#[Group('CRUD-30')]
class PackageTest extends HttpTestCase {
    private const PACKAGE = 'anubis-programmer/anu-crud';

    private static $path;

    public static function setUpBeforeClass(): void {
        if(!getenv('COMPOSER_BINARY')) {
            self::markTestSkipped('COMPOSER_BINARY is not set, run the tests with "composer test"');
        }

        self::$path = sys_get_temp_dir() . '/anu-crud-' . bin2hex(random_bytes(8));
        mkdir(self::$path . '/project', 0700, true);

        try {
            self::createRepository();
            self::createProject();
        } catch(RuntimeException $exception) {
            self::remove(self::$path);

            throw $exception;
        }

        parent::setUpBeforeClass();
    }

    protected static function serverArguments() {
        return [self::$path . '/project/public/app.php'];
    }

    public static function tearDownAfterClass(): void {
        if(is_null(self::$path)) {
            return;
        }

        parent::tearDownAfterClass();
        self::remove(self::$path);
    }

    private static function createRepository() {
        $repository = self::$path . '/repository';
        mkdir($repository);

        foreach(['composer.json', 'config.php', 'core', 'public'] as $name) {
            self::copy(__DIR__ . "/../../$name", "$repository/$name");
        }

        self::execute(['git', 'init', '--quiet'], $repository);
        self::release('v4.0.0');
    }

    private static function release($tag) {
        $repository = self::$path . '/repository';
        self::execute(['git', 'add', '--all'], $repository);
        self::execute([
            'git', '-c', 'user.name=Test', '-c', 'user.email=test@example.com', '-c', 'commit.gpgsign=false',
            'commit', '--quiet', '-m', $tag
        ], $repository);
        self::execute(['git', '-c', 'tag.gpgsign=false', 'tag', $tag], $repository);
    }

    private static function createProject() {
        $project = self::$path . '/project';
        file_put_contents("$project/composer.json", json_encode([
            'repositories' => [
                ['type' => 'vcs', 'url' => self::$path . '/repository'],
                ['packagist.org' => false]
            ]
        ]));
        self::composer(['require', self::PACKAGE . ':^4.0']);

        foreach(['config.php', 'public'] as $name) {
            self::copy("$project/vendor/" . self::PACKAGE . "/$name", "$project/$name");
        }

        file_put_contents("$project/config.php", str_replace(
            "'CORS_ALLOWED_ORIGINS', []",
            "'CORS_ALLOWED_ORIGINS', ['https://allowed.example']",
            file_get_contents("$project/config.php")
        ));
        file_put_contents("$project/public/app.php", str_replace(
            '$router->run();',
            '$router->get(\'/forms/:forms\', fn($request) => json_encode($request->urlParams)); $router->run();',
            file_get_contents("$project/public/app.php")
        ));
    }

    private static function composer($arguments) {
        self::execute(
            array_merge([PHP_BINARY, getenv('COMPOSER_BINARY')], $arguments, ['--no-interaction', '--no-progress']),
            self::$path . '/project',
            array_merge(getenv(), ['COMPOSER_HOME' => self::$path . '/composer-home'])
        );
    }

    private static function execute($command, $directory, $environment = null) {
        $logFile = self::$path . '/output.txt';
        $process = proc_open(
            $command,
            [['null'], ['file', $logFile, 'w'], ['redirect', 1]],
            $pipes,
            $directory,
            $environment
        );

        if(proc_close($process) !== 0) {
            throw new RuntimeException(implode(' ', $command) . "\n" . file_get_contents($logFile));
        }
    }

    private static function copy($source, $target) {
        if(is_file($source)) {
            copy($source, $target);

            return;
        }

        mkdir($target);

        foreach(array_diff(scandir($source), ['.', '..']) as $name) {
            self::copy("$source/$name", "$target/$name");
        }
    }

    private static function remove($path) {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach($files as $file) {
            chmod($file->getPathname(), 0700);
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }

        rmdir($path);
    }

    private static function hashApplicationFiles() {
        $project = self::$path . '/project';
        $hashes = [];

        foreach(['composer.json', 'config.php', 'public/.htaccess', 'public/app.php', 'public/index.php'] as $name) {
            $hashes[$name] = hash_file('sha256', "$project/$name");
        }

        return $hashes;
    }

    public function testInstalledPackageAnswersARequest() {
        $response = $this->send('GET', '/app/forms/12', '', ['Origin' => 'https://allowed.example']);

        $this->assertSame(200, $response['status'], $response['body']);
        $this->assertSame('{"forms":"12"}', $response['body']);
        $this->assertSame('https://allowed.example', $response['headers']['access-control-allow-origin']);
        $this->assertSame('', $this->readLog());
    }

    public function testPackageHasNoOtherDependency() {
        $installed = json_decode(
            file_get_contents(self::$path . '/project/vendor/composer/installed.json'),
            true
        );

        $this->assertSame([self::PACKAGE], array_column($installed['packages'], 'name'));
    }

    public function testUpdateKeepsTheApplicationFiles() {
        $repository = self::$path . '/repository';
        $hashes = self::hashApplicationFiles();

        foreach(['core/Router.php' => 'Not found', 'config.php' => 'app', 'public/index.php' => 'It works!'] as $name => $text) {
            $content = file_get_contents("$repository/$name");
            $this->assertStringContainsString($text, $content);
            file_put_contents("$repository/$name", str_replace($text, 'Changed by 4.1.0', $content));
        }

        self::release('v4.1.0');
        self::composer(['update']);

        $this->assertSame($hashes, self::hashApplicationFiles());

        $response = $this->send('GET', '/app/nope');
        $this->assertError(404, 'not_found', $response);
        $this->assertStringContainsString('Changed by 4.1.0', $response['body']);
    }
}
