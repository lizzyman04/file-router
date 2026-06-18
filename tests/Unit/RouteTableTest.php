<?php

namespace FileRouter\Tests\Unit;

use FileRouter\FileRouter;
use PHPUnit\Framework\TestCase;

class RouteTableTest extends TestCase
{
    private FileRouter $router;

    protected function setUp(): void
    {
        $this->router = new FileRouter(__DIR__ . '/../fixtures/router');
    }

    public function testRouteTableGroupsMethodsPerFile(): void
    {
        $table = $this->router->routeTable();

        $patterns = \array_column($table, 'pattern');
        $this->assertContains('/', $patterns);
        $this->assertContains('/users/{id}', $patterns);
        $this->assertContains('/files/{slug:*}', $patterns);
        $this->assertContains('/dashboard', $patterns);
    }

    public function testMultiMethodFileIsOneEntryWithAllMethods(): void
    {
        $table = $this->router->routeTable();

        $entry = null;
        foreach ($table as $row) {
            if ($row['pattern'] === '/users/{id}') {
                $entry = $row;
                break;
            }
        }

        $this->assertNotNull($entry);
        $this->assertStringEndsWith('[id].php', $entry['file']);
        \sort($entry['methods']);
        $this->assertSame(['GET', 'PUT'], $entry['methods']);
    }

    public function testEveryEntryHasFileMethodsAndPattern(): void
    {
        foreach ($this->router->routeTable() as $row) {
            $this->assertArrayHasKey('methods', $row);
            $this->assertArrayHasKey('pattern', $row);
            $this->assertArrayHasKey('file', $row);
            $this->assertNotEmpty($row['methods']);
            $this->assertFileExists($row['file']);
        }
    }
}
