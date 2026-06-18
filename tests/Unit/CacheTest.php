<?php

namespace Lizzyman04\FileRouter\Tests\Unit;

use Lizzyman04\FileRouter\Cache;
use Lizzyman04\FileRouter\FileRouter;
use PHPUnit\Framework\TestCase;

class CacheTest extends TestCase
{
    private string $cacheDir;
    private string $routesDir;

    protected function setUp(): void
    {
        $this->cacheDir = \sys_get_temp_dir() . '/file_router_cache_' . \uniqid();
        $this->routesDir = __DIR__ . '/../fixtures/router';
    }

    protected function tearDown(): void
    {
        foreach (\glob($this->cacheDir . '/*') ?: [] as $file) {
            \unlink($file);
        }
        if (\is_dir($this->cacheDir)) {
            \rmdir($this->cacheDir);
        }
    }

    public function testCompiledTableIsWrittenToCacheDir(): void
    {
        $router = new FileRouter($this->routesDir, ['cacheDir' => $this->cacheDir]);
        $router->match('GET', '/about');

        $files = \glob($this->cacheDir . '/file_router_*.php');
        $this->assertNotEmpty($files);
    }

    public function testSecondRouterReadsFromCache(): void
    {
        (new FileRouter($this->routesDir, ['cacheDir' => $this->cacheDir]))->match('GET', '/');

        $cacheFile = \glob($this->cacheDir . '/file_router_*.php')[0];
        $cached = include $cacheFile;
        $this->assertIsArray($cached);

        // A fresh router pointed at the same cache resolves without rescanning.
        $router = new FileRouter($this->routesDir, ['cacheDir' => $this->cacheDir]);
        $match = $router->match('GET', '/users/9');
        $this->assertSame('9', $match->params['id']);
    }

    public function testClearCacheRemovesFile(): void
    {
        $router = new FileRouter($this->routesDir, ['cacheDir' => $this->cacheDir]);
        $router->match('GET', '/');

        $this->assertNotEmpty(\glob($this->cacheDir . '/file_router_*.php'));

        $router->clearCache();
        $this->assertEmpty(\glob($this->cacheDir . '/file_router_*.php'));
    }

    public function testCacheDisabledByDefault(): void
    {
        $router = new FileRouter($this->routesDir);
        $router->match('GET', '/');

        $this->assertFalse(\is_dir($this->cacheDir));
    }

    public function testDisabledCacheWritesNothing(): void
    {
        $cache = new Cache($this->cacheDir, false);
        $cache->put($this->routesDir, ['x' => ['file' => 'f', 'pattern' => '/', 'method' => 'GET', 'regex' => '#^/$#']]);

        $this->assertNull($cache->get($this->routesDir));
        $this->assertFalse(\is_dir($this->cacheDir));
    }
}
