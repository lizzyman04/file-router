<?php

namespace FileRouter\Tests\Unit;

use FileRouter\Extractor\CommentMethodExtractor;
use PHPUnit\Framework\TestCase;

class CommentMethodExtractorTest extends TestCase
{
    /** @var string[] */
    private array $tmp = [];

    protected function tearDown(): void
    {
        foreach ($this->tmp as $file) {
            @\unlink($file);
        }
    }

    private function routeFile(string $body): string
    {
        $file = \tempnam(\sys_get_temp_dir(), 'route') . '.php';
        \file_put_contents($file, $body);
        $this->tmp[] = $file;

        return $file;
    }

    public function testReadsDeclaredMethods(): void
    {
        $file = $this->routeFile("<?php\n// @methods GET, PUT\nreturn fn () => null;");

        $methods = (new CommentMethodExtractor())->extract($file);
        \sort($methods);
        $this->assertSame(['GET', 'PUT'], $methods);
    }

    public function testDefaultsToGetWhenNoAnnotation(): void
    {
        $file = $this->routeFile("<?php\nreturn fn () => null;");

        $this->assertSame(['GET'], (new CommentMethodExtractor())->extract($file));
    }

    public function testWildcardExpandsToAllMethods(): void
    {
        $file = $this->routeFile("<?php\n// @methods *\nreturn fn () => null;");

        $methods = (new CommentMethodExtractor())->extract($file);
        $this->assertContains('GET', $methods);
        $this->assertContains('DELETE', $methods);
        $this->assertContains('OPTIONS', $methods);
    }

    public function testIsCaseInsensitiveAndDeduplicates(): void
    {
        $file = $this->routeFile("<?php\n// @methods get, GET, post\nreturn fn () => null;");

        $methods = (new CommentMethodExtractor())->extract($file);
        \sort($methods);
        $this->assertSame(['GET', 'POST'], $methods);
    }
}
