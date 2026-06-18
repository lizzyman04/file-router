<?php

namespace Lizzyman04\FileRouter\Extractor;

use Lizzyman04\FileRouter\MethodExtractor;

/**
 * Reads HTTP methods from Fluxor-style `Flow::METHOD()` declarations.
 *
 * Scans the file source for `Flow::GET(`, `Flow::POST(`, etc. `Flow::ANY()`
 * expands to every standard method. A file with no declaration defaults to GET.
 * This is the default extractor so the package can route Fluxor route files
 * unchanged, but it has no dependency on Fluxor itself — it only reads text.
 */
final class FlowMethodExtractor implements MethodExtractor
{
    private const ANY_METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'];

    public function extract(string $file): array
    {
        $content = @\file_get_contents($file);
        if ($content === false) {
            return ['GET'];
        }

        \preg_match_all('/Flow::([A-Z]+)\s*\(/', $content, $matches);

        if (empty($matches[1])) {
            return ['GET'];
        }

        if (\in_array('ANY', $matches[1], true)) {
            return self::ANY_METHODS;
        }

        return \array_values(\array_unique($matches[1]));
    }
}
