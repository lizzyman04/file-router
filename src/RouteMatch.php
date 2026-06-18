<?php

namespace Lizzyman04\FileRouter;

/**
 * Result of matching a request against the route table.
 *
 * Either a successful match (a route file + extracted params) or a
 * method-not-allowed result (the path matched a known pattern, but not for the
 * requested method — carries the allowed methods for a 405 `Allow` header).
 */
final class RouteMatch
{
    /**
     * @param array<string,string> $params
     * @param string[] $allowedMethods
     */
    private function __construct(
        public readonly ?string $file,
        public readonly array $params,
        public readonly string $pattern,
        public readonly string $method,
        public readonly bool $methodNotAllowed,
        public readonly array $allowedMethods,
    ) {
    }

    /**
     * @param array<string,string> $params
     */
    public static function found(string $file, array $params, string $pattern, string $method): self
    {
        return new self($file, $params, $pattern, $method, false, []);
    }

    /**
     * @param string[] $allowedMethods
     */
    public static function methodNotAllowed(string $pattern, string $method, array $allowedMethods): self
    {
        return new self(null, [], $pattern, $method, true, $allowedMethods);
    }

    public function isMethodNotAllowed(): bool
    {
        return $this->methodNotAllowed;
    }
}
