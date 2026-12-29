<?php

namespace FileRouter\Tests\Unit;

use FileRouter\Extractor\FixedMethodExtractor;
use FileRouter\FileRouter;
use PHPUnit\Framework\TestCase;

class PriorityTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = \sys_get_temp_dir() . '/file_router_' . \bin2hex(\random_bytes(6));
        \mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() ? \rmdir($item->getPathname()) : \unlink($item->getPathname());
        }
        \rmdir($this->dir);
    }

    private function router(string ...$files): FileRouter
    {
        foreach ($files as $file) {
            @\mkdir(\dirname("{$this->dir}/routes/{$file}"), 0777, true);
            \file_put_contents("{$this->dir}/routes/{$file}", '<?php');
        }

        return new FileRouter("{$this->dir}/routes", ['methodExtractor' => new FixedMethodExtractor()]);
    }

    public function testEarlierStaticSegmentWins(): void
    {
        $router = $this->router(
            '[...all].php',
            '[x]/new.php',
            '[x]/[y].php',
            'b/[id].php',
            'b/[...rest].php',
            'b/index.php'
        );

        foreach ([
            '/b' => '/b',
            '/b/new' => '/b/{id}',
            '/b/1/2' => '/b/{rest:*}',
            '/c/new' => '/{x}/new',
            '/c/other' => '/{x}/{y}',
            '/c' => '/{all:*}',
        ] as $path => $pattern) {
            $this->assertSame($pattern, $router->match('GET', $path)?->pattern, $path);
        }
    }

    public function testConflictingFilesAreLogged(): void
    {
        $log = "{$this->dir}/error.log";
        $previous = \ini_set('error_log', $log);

        try {
            $table = $this->router('users.php', '(a)/users.php', 'other.php')->routeTable();
        } finally {
            \ini_set('error_log', (string) $previous);
        }

        $this->assertCount(2, $table);
        $this->assertSame(1, \substr_count((string) \file_get_contents($log), 'GET /users is defined by both'));
    }
}
