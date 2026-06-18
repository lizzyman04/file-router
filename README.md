# file-router

Next.js-style **file-based routing** for PHP. The directory structure *is* the
route table — no separate route file to keep in sync. Zero runtime
dependencies, framework-agnostic, PHP 8.1+.

Extracted from [Fluxor](https://github.com/lizzyman04/fluxor) so it can be used
standalone or dropped into any stack.

## Install

```bash
composer require lizzyman04/file-router
```

## Routing conventions

| File on disk                 | URL pattern          | Params         |
|------------------------------|----------------------|----------------|
| `index.php`                  | `/`                  | —              |
| `about.php`                  | `/about`             | —              |
| `users/[id].php`             | `/users/{id}`        | `id`           |
| `posts/[id]/comments.php`    | `/posts/{id}/comments` | `id`         |
| `files/[...slug].php`        | `/files/{slug:*}` (catch-all) | `slug` (rest of path) |
| `(admin)/dashboard.php`      | `/dashboard`         | group folder stripped |

Matching is specificity-ordered: **static > dynamic > catch-all**, so
`/users/me` beats `/users/[id]`.

## Standalone usage

```php
use Lizzyman04\FileRouter\FileRouter;

$router = new FileRouter(__DIR__ . '/routes');

$match = $router->match($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);

if ($match === null) {
    http_response_code(404);
} elseif ($match->isMethodNotAllowed()) {
    http_response_code(405);
    header('Allow: ' . implode(', ', $match->allowedMethods));
} else {
    // $match->file   — the route file to include/dispatch
    // $match->params — e.g. ['id' => '42'] for /users/42
    (function (string $__file, array $params) {
        include $__file;
    })($match->file, $match->params);
}
```

## PSR-7

`match()` takes a method and a path string, so any PSR-7 request adapts in one line:

```php
$match = $router->match(
    $request->getMethod(),
    $request->getUri()->getPath()
);
```

## Options

```php
$router = new FileRouter(__DIR__ . '/routes', [
    // Where compiled routes are cached. Omit for no caching (compile per request).
    'cacheDir' => __DIR__ . '/var/cache',
    'cache'    => true,

    // How route files declare their HTTP methods. Default: Flow syntax.
    'methodExtractor' => new \Lizzyman04\FileRouter\Extractor\FlowMethodExtractor(),
]);

$router->clearCache(); // invalidate the compiled table
```

### Method extractors

A route file can serve several HTTP methods; how that's declared is pluggable
via the `MethodExtractor` interface.

- **`FlowMethodExtractor`** (default) — reads `Flow::GET()`, `Flow::POST()`, …
  declarations (Fluxor style). `Flow::ANY()` expands to all methods. No
  dependency on Fluxor; it only reads the file's text.
- **`FixedMethodExtractor`** — every route file serves the same fixed set of
  methods (e.g. you dispatch by method inside the file).
- **Custom** — implement `MethodExtractor::extract(string $file): array`.

## Framework adapters

- Laravel — tracked in [fluxor#3](https://github.com/lizzyman04/fluxor/issues/3)
- Symfony — tracked in [fluxor#5](https://github.com/lizzyman04/fluxor/issues/5)

## Testing

```bash
composer test
```

## License

MIT
