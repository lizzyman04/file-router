<?php

namespace FileRouter;

/**
 * Scans a routes directory and compiles it into a flat route table.
 *
 * Filesystem conventions (Next.js style):
 *   index.php        -> /
 *   about.php        -> /about
 *   users/[id].php   -> /users/{id}        (dynamic segment)
 *   files/[...x].php -> /files/{x:*}        (catch-all)
 *   (group)/...      -> group segment is stripped from the URL
 *
 * Output is keyed "METHOD|pattern" so multiple methods per file each get a row,
 * sorted by specificity, segment by segment (static > dynamic > catch-all), so the first regex hit
 * during matching is always the most specific route.
 */
final class Compiler
{
    private string $routesDir;
    private MethodExtractor $methodExtractor;

    public function __construct(string $routesDir, MethodExtractor $methodExtractor)
    {
        $this->routesDir = \rtrim(\str_replace('\\', '/', $routesDir), '/');
        $this->methodExtractor = $methodExtractor;
    }

    public function routesDir(): string
    {
        return $this->routesDir;
    }

    /**
     * @return array<string,array{file:string,pattern:string,method:string,regex:string}>
     */
    public function compile(): array
    {
        $routes = [];
        $this->scan($this->routesDir, $routes);
        return $this->sort($routes);
    }

    /**
     * @param array<string,array{file:string,pattern:string,method:string,regex:string}> $routes
     */
    private function scan(string $dir, array &$routes): void
    {
        $items = @\scandir($dir);
        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $fullPath = $dir . '/' . $item;

            if (\is_dir($fullPath)) {
                $this->scan($fullPath, $routes);
                continue;
            }

            if (\pathinfo($item, PATHINFO_EXTENSION) !== 'php') {
                continue;
            }

            $relativePath = \substr($fullPath, \strlen($this->routesDir) + 1);
            $pattern = $this->buildPattern($relativePath);
            $regex = $this->buildRegex($pattern);

            foreach ($this->methodExtractor->extract($fullPath) as $method) {
                $method = \strtoupper($method);
                $key = $method . '|' . $pattern;
                if (isset($routes[$key])) {
                    \error_log("[file-router] {$method} {$pattern} is defined by both "
                        . "{$routes[$key]['file']} and {$fullPath}; using the latter.");
                }
                $routes[$key] = [
                    'file' => $fullPath,
                    'pattern' => $pattern,
                    'method' => $method,
                    'regex' => $regex,
                ];
            }
        }
    }

    private function buildPattern(string $relativePath): string
    {
        $parts = \explode('/', \str_replace('\\', '/', $relativePath));
        $lastIndex = \count($parts) - 1;
        $segments = [];

        foreach ($parts as $i => $part) {
            if ($i === $lastIndex) {
                $name = \pathinfo($part, PATHINFO_FILENAME);
                if ($name === 'index') {
                    continue;
                }
                $segments[] = $this->mapSegment($name);
                continue;
            }

            // Route group e.g. (admin) — present on disk, absent from the URL.
            if (\preg_match('/^\([a-zA-Z_][a-zA-Z0-9_]*\)$/', $part)) {
                continue;
            }

            $segments[] = $this->mapSegment($part);
        }

        return empty($segments) ? '/' : '/' . \implode('/', $segments);
    }

    private function mapSegment(string $part): string
    {
        if (\preg_match('/^\[\.\.\.([a-zA-Z_][a-zA-Z0-9_]*)\]$/', $part, $m)) {
            return '{' . $m[1] . ':*}';
        }
        if (\preg_match('/^\[([a-zA-Z_][a-zA-Z0-9_]*)\]$/', $part, $m)) {
            return '{' . $m[1] . '}';
        }
        return $part;
    }

    private function buildRegex(string $pattern): string
    {
        if ($pattern === '/') {
            return '#^/$#';
        }

        $parts = \preg_split('/(\{[a-zA-Z_][a-zA-Z0-9_]*(?::\*)?\})/', $pattern, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $regex = '';

        foreach ($parts as $part) {
            if (\preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*):\*\}$/', $part, $m)) {
                $regex .= '(?P<' . $m[1] . '>.+)';
            } elseif (\preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/', $part, $m)) {
                $regex .= '(?P<' . $m[1] . '>[^/]+)';
            } else {
                $regex .= \preg_quote($part, '#');
            }
        }

        return '#^' . $regex . '$#';
    }

    /**
     * Order routes so the first match is the most specific one, comparing
     * segment by segment from the left: static, then dynamic, then catch-all.
     *
     * @param array<string,array{file:string,pattern:string,method:string,regex:string}> $routes
     * @return array<string,array{file:string,pattern:string,method:string,regex:string}>
     */
    private function sort(array $routes): array
    {
        \uasort($routes, static fn(array $a, array $b): int => \strcmp(
            self::specificity($a['pattern']),
            self::specificity($b['pattern'])
        ));

        return $routes;
    }

    /**
     * One digit per segment, e.g. "/users/{id}" -> "01".
     */
    private static function specificity(string $pattern): string
    {
        $key = '';
        foreach (\explode('/', \trim($pattern, '/')) as $segment) {
            $key .= match (true) {
                \str_ends_with($segment, ':*}') => '2',
                \str_starts_with($segment, '{') => '1',
                default => '0',
            };
        }

        return $key;
    }
}
