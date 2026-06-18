<?php

namespace Lizzyman04\FileRouter\Tests\Unit;

use Lizzyman04\FileRouter\FileRouter;
use PHPUnit\Framework\TestCase;

class FileRouterTest extends TestCase
{
    private FileRouter $router;

    protected function setUp(): void
    {
        // No cacheDir => compile every time, no on-disk artifacts.
        $this->router = new FileRouter(__DIR__ . '/../fixtures/router');
    }

    public function testMatchesRoot(): void
    {
        $match = $this->router->match('GET', '/');

        $this->assertNotNull($match);
        $this->assertStringEndsWith('index.php', $match->file);
        $this->assertSame('/', $match->pattern);
    }

    public function testMatchesStaticRoute(): void
    {
        $match = $this->router->match('GET', '/about');

        $this->assertNotNull($match);
        $this->assertStringEndsWith('about.php', $match->file);
        $this->assertSame([], $match->params);
    }

    public function testMatchesDynamicParam(): void
    {
        $match = $this->router->match('GET', '/users/123');

        $this->assertNotNull($match);
        $this->assertStringEndsWith('[id].php', $match->file);
        $this->assertSame('123', $match->params['id']);
    }

    public function testMatchesNestedDynamicParam(): void
    {
        $match = $this->router->match('GET', '/posts/42/comments');

        $this->assertNotNull($match);
        $this->assertStringEndsWith('comments.php', $match->file);
        $this->assertSame('42', $match->params['id']);
    }

    public function testMatchesCatchAll(): void
    {
        $match = $this->router->match('GET', '/files/2024/reports/q1.pdf');

        $this->assertNotNull($match);
        $this->assertStringEndsWith('[...slug].php', $match->file);
        $this->assertSame('2024/reports/q1.pdf', $match->params['slug']);
    }

    public function testRouteGroupSegmentIsStrippedFromUrl(): void
    {
        $match = $this->router->match('GET', '/dashboard');

        $this->assertNotNull($match);
        $this->assertStringEndsWith('dashboard.php', $match->file);
        $this->assertSame('/dashboard', $match->pattern);
    }

    public function testStaticWinsOverDynamic(): void
    {
        $match = $this->router->match('GET', '/users/me');

        $this->assertNotNull($match);
        $this->assertStringEndsWith('me.php', $match->file);
    }

    public function testStaticWinsOverCatchAll(): void
    {
        $match = $this->router->match('GET', '/files/list');

        $this->assertNotNull($match);
        $this->assertStringEndsWith('list.php', $match->file);
    }

    public function testUnknownPathReturnsNull(): void
    {
        $this->assertNull($this->router->match('GET', '/nope'));
    }

    public function testMethodNotAllowed(): void
    {
        $match = $this->router->match('DELETE', '/users/123');

        $this->assertNotNull($match);
        $this->assertTrue($match->isMethodNotAllowed());
        $this->assertNull($match->file);
        $this->assertContains('GET', $match->allowedMethods);
        $this->assertContains('PUT', $match->allowedMethods);
        $this->assertNotContains('DELETE', $match->allowedMethods);
    }

    public function testSecondaryMethodMatches(): void
    {
        $match = $this->router->match('PUT', '/users/123');

        $this->assertNotNull($match);
        $this->assertFalse($match->isMethodNotAllowed());
        $this->assertSame('PUT', $match->method);
    }

    public function testTrailingSlashIsIgnored(): void
    {
        $match = $this->router->match('GET', '/about/');

        $this->assertNotNull($match);
        $this->assertStringEndsWith('about.php', $match->file);
    }

    public function testQueryStringIsIgnored(): void
    {
        $match = $this->router->match('GET', '/users/7?ref=x');

        $this->assertNotNull($match);
        $this->assertSame('7', $match->params['id']);
    }
}
