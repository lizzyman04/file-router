<?php

namespace FileRouter\Extractor;

use FileRouter\MethodExtractor;

/**
 * Reads HTTP methods from a `@methods` header comment in a route file.
 *
 *     <?php
 *     // @methods GET, PUT
 *     return fn ($request, $params) => ...;
 *
 * `@methods *` (or `ANY`) expands to every standard method; a file with no
 * `@methods` line defaults to GET. Framework-neutral: route files stay plain
 * PHP callables, and the method list is read from text — the file is never
 * executed during the scan.
 */
final class CommentMethodExtractor implements MethodExtractor
{
    private const ANY_METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'];

    public function extract(string $file): array
    {
        $content = @\file_get_contents($file);
        if ($content === false) {
            return ['GET'];
        }

        if (!\preg_match('/@methods\s+([^\r\n]+)/i', $content, $m)) {
            return ['GET'];
        }

        $raw = \trim($m[1]);
        if ($raw === '*' || \strtoupper($raw) === 'ANY') {
            return self::ANY_METHODS;
        }

        $methods = \preg_split('/[\s,]+/', \strtoupper($raw), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return $methods === [] ? ['GET'] : \array_values(\array_unique($methods));
    }
}
