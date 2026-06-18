<?php

namespace Lizzyman04\FileRouter;

use Lizzyman04\FileRouter\Extractor\FlowMethodExtractor;

/**
 * Next.js-style file-based router for PHP. Framework-agnostic, zero runtime deps.
 *
 * Point it at a directory of route files and ask it to match a method + path:
 *
 *     $router = new FileRouter('/app/router');
 *     $match = $router->match('GET', '/users/42');
 *     if ($match === null)            { http_response_code(404); }
 *     elseif ($match->isMethodNotAllowed()) {
 *         http_response_code(405);
 *         header('Allow: ' . implode(', ', $match->allowedMethods));
 *     } else {
 *         // $match->file is the route file; $match->params holds ['id' => '42']
 *     }
 *
 * Options:
 *   - methodExtractor: how route files declare HTTP methods (default: Flow syntax)
 *   - cacheDir:        directory for the compiled-route cache (default: no cache)
 *   - cache:           toggle caching when a cacheDir is set (default: true)
 */
final class FileRouter
{
    private Compiler $compiler;
    private Cache $cache;

    /** @var array<string,array{file:string,pattern:string,method:string,regex:string}>|null */
    private ?array $routes = null;

    /**
     * @param array{methodExtractor?:MethodExtractor,cacheDir?:?string,cache?:bool} $options
     */
    public function __construct(string $routesDir, array $options = [])
    {
        $extractor = $options['methodExtractor'] ?? new FlowMethodExtractor();
        $this->compiler = new Compiler($routesDir, $extractor);
        $this->cache = new Cache($options['cacheDir'] ?? null, $options['cache'] ?? true);
    }

    public function match(string $method, string $path): ?RouteMatch
    {
        $method = \strtoupper($method);
        $path = $this->normalizePath($path);
        $routes = $this->routes();

        $fallbackPattern = null;

        foreach ($routes as $key => $route) {
            if (!\preg_match($route['regex'], $path, $matches)) {
                continue;
            }

            [$routeMethod] = \explode('|', $key, 2);

            if ($routeMethod === $method || $routeMethod === 'ANY') {
                /** @var array<string,string> $params */
                $params = \array_filter($matches, '\is_string', ARRAY_FILTER_USE_KEY);
                return RouteMatch::found($route['file'], $params, $route['pattern'], $method);
            }

            $fallbackPattern ??= $route['pattern'];
        }

        if ($fallbackPattern !== null) {
            return RouteMatch::methodNotAllowed(
                $fallbackPattern,
                $method,
                $this->allowedMethodsFor($fallbackPattern)
            );
        }

        return null;
    }

    public function clearCache(): void
    {
        $this->cache->clear($this->compiler->routesDir());
        $this->routes = null;
    }

    /**
     * @return array<string,array{file:string,pattern:string,method:string,regex:string}>
     */
    private function routes(): array
    {
        if ($this->routes !== null) {
            return $this->routes;
        }

        $cached = $this->cache->get($this->compiler->routesDir());
        if ($cached !== null) {
            return $this->routes = $cached;
        }

        $routes = $this->compiler->compile();
        $this->cache->put($this->compiler->routesDir(), $routes);

        return $this->routes = $routes;
    }

    /**
     * @return string[]
     */
    private function allowedMethodsFor(string $pattern): array
    {
        $allowed = [];
        foreach ($this->routes() as $key => $route) {
            if ($route['pattern'] === $pattern) {
                [$method] = \explode('|', $key, 2);
                $allowed[] = $method;
            }
        }
        return \array_values(\array_unique($allowed));
    }

    private function normalizePath(string $path): string
    {
        $path = \explode('?', $path)[0];
        $path = '/' . \trim($path, '/');
        return $path === '/' ? '/' : \rtrim($path, '/');
    }
}
