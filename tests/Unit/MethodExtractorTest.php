<?php

namespace Lizzyman04\FileRouter\Tests\Unit;

use Lizzyman04\FileRouter\Extractor\FixedMethodExtractor;
use Lizzyman04\FileRouter\Extractor\FlowMethodExtractor;
use Lizzyman04\FileRouter\FileRouter;
use PHPUnit\Framework\TestCase;

class MethodExtractorTest extends TestCase
{
    private string $routesDir;

    protected function setUp(): void
    {
        $this->routesDir = __DIR__ . '/../fixtures/router';
    }

    public function testFlowExtractorReadsDeclaredMethods(): void
    {
        $methods = (new FlowMethodExtractor())->extract($this->routesDir . '/users/[id].php');

        \sort($methods);
        $this->assertSame(['GET', 'PUT'], $methods);
    }

    public function testFlowExtractorDefaultsToGet(): void
    {
        $tmp = \tempnam(\sys_get_temp_dir(), 'route');
        \file_put_contents($tmp, "<?php return fn() => null;");

        $this->assertSame(['GET'], (new FlowMethodExtractor())->extract($tmp));

        \unlink($tmp);
    }

    public function testFixedExtractorAppliesSameMethodsToEveryFile(): void
    {
        $extractor = new FixedMethodExtractor(['get', 'post']);

        $this->assertSame(['GET', 'POST'], $extractor->extract('/any/file.php'));
    }

    public function testRouterHonoursCustomExtractor(): void
    {
        $router = new FileRouter($this->routesDir, [
            'methodExtractor' => new FixedMethodExtractor(['GET', 'POST']),
        ]);

        // about.php only declares Flow::GET, but the fixed extractor grants POST.
        $match = $router->match('POST', '/about');
        $this->assertNotNull($match);
        $this->assertFalse($match->isMethodNotAllowed());
        $this->assertSame('POST', $match->method);
    }
}
