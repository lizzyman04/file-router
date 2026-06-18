<?php

namespace Lizzyman04\FileRouter\Extractor;

use Lizzyman04\FileRouter\MethodExtractor;

/**
 * Treats every route file as handling the same fixed set of HTTP methods.
 *
 * Useful when route files don't self-declare methods (e.g. each file is a
 * plain handler and you dispatch by method inside it), or as a simple default
 * for non-Fluxor setups.
 */
final class FixedMethodExtractor implements MethodExtractor
{
    /** @var string[] */
    private array $methods;

    /**
     * @param string[] $methods Uppercase HTTP method names.
     */
    public function __construct(array $methods = ['GET'])
    {
        $this->methods = \array_values(\array_unique(\array_map('strtoupper', $methods)));
    }

    public function extract(string $file): array
    {
        return $this->methods;
    }
}
