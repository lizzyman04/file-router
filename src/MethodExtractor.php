<?php

namespace Lizzyman04\FileRouter;

/**
 * Determines which HTTP methods a route file handles.
 *
 * File-based routing maps one file to one URL pattern, but a single file may
 * serve several HTTP methods. How those methods are declared is a convention
 * of the host framework, so it is pluggable: provide your own implementation
 * to the FileRouter to match your route-file style.
 */
interface MethodExtractor
{
    /**
     * @param string $file Absolute path to a route file.
     * @return string[] Uppercase HTTP method names (e.g. ['GET', 'POST']).
     */
    public function extract(string $file): array;
}
