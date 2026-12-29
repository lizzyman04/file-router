<?php

namespace FileRouter;

/**
 * Optional on-disk cache for the compiled route table.
 *
 * Unlike Fluxor's original cache, the directory is injected — the package makes
 * no assumption about a `storage/` path. Pass null (or disable) to skip caching
 * entirely, e.g. in tests or when the host framework already caches.
 */
final class Cache
{
    private ?string $dir;
    private bool $enabled;

    public function __construct(?string $dir = null, bool $enabled = true)
    {
        $this->dir = $dir !== null ? \rtrim($dir, '/') : null;
        $this->enabled = $enabled && $dir !== null;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    /**
     * @return array<string,array{file:string,pattern:string,method:string,regex:string}>|null
     */
    public function get(string $routesDir): ?array
    {
        if (!$this->enabled) {
            return null;
        }

        $file = $this->fileFor($routesDir);
        if (!\is_file($file)) {
            return null;
        }

        $data = include $file;
        return \is_array($data) ? $data : null;
    }

    /**
     * @param array<string,array{file:string,pattern:string,method:string,regex:string}> $routes
     */
    public function put(string $routesDir, array $routes): void
    {
        if (!$this->enabled || $this->dir === null) {
            return;
        }

        if (!\is_dir($this->dir)) {
            @\mkdir($this->dir, 0775, true);
        }

        // Write aside and rename, so a concurrent request never reads half a file.
        $file = $this->fileFor($routesDir);
        $temporary = $file . '.' . \bin2hex(\random_bytes(6)) . '.tmp';

        if (@\file_put_contents($temporary, '<?php return ' . \var_export($routes, true) . ';') === false) {
            return; // An unwritable cache only costs speed.
        }

        if (!@\rename($temporary, $file)) {
            @\unlink($temporary);
        }
    }

    public function clear(string $routesDir): void
    {
        if ($this->dir === null) {
            return;
        }

        $file = $this->fileFor($routesDir);
        if (\is_file($file)) {
            @\unlink($file);
        }
    }

    private function fileFor(string $routesDir): string
    {
        $key = \md5(\rtrim(\str_replace('\\', '/', $routesDir), '/'));
        return $this->dir . '/file_router_' . $key . '.php';
    }
}
