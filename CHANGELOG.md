# Changelog

## [1.1.0] - 2026-12-29

### Changed
- Routes are matched segment by segment, preferring static segments from the left, as in Next.js: `/b/new` matches `b/[id].php` rather than `[x]/new.php`. Clear any compiled-route cache after upgrading.

### Added
- Files that define the same method and URL are reported in the PHP error log when routes are compiled.

### Fixed
- The route cache is written atomically, and an unwritable cache directory no longer raises a warning.

## [1.0.0]

Initial release.
