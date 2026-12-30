# Changelog

All notable changes to `asimcreative/laravel-maintenance-page` are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## Unreleased

### Fixed

- An `estimated_return` that starts with a date but cannot be read as one, such as `2026-12-31, around 6 in the evening`, was silently left off the 503 page. It is now shown as free text.

## [1.0.2] - 2026-12-21

### Fixed

- The 419 page no longer shows a "Go back" button that links to the site root when the request has no Referer (and no previous URL in the session). Laravel's `url()->previous()` falls back to `/` in that case, so the page showed two buttons to the homepage.
- The 403 page dropped the reason given with `abort(403, '...')` or by a policy and always said "The request could not be completed.". Laravel's own 403 page, which this package replaces, shows it. The reason is now shown (escaped), unless `pages.403.message` is set in the config.
- The page direction ignored the script in the locale: `ur_Latn` (Roman Urdu) was rendered right-to-left and `pa_Arab` (Shahmukhi Punjabi) left-to-right. A script subtag now decides the direction.

## [1.0.1] - 2026-12-16

### Changed

- README: install instructions now add the GitHub repository as a Composer VCS repository first, because the package is not on Packagist yet.
- README: removed the Packagist version and download badges, which showed "not found".
- README: the intro no longer says "in one `composer require`", since installing from GitHub takes two commands.

## [1.0.0] - 2026-12-16

### Added

- Blade views for maintenance (503) and error pages (404, 419, 429, 500), plus generic 4xx and 5xx pages, under the `maintenance::` namespace.
- Works with `php artisan down --render="maintenance::503"`, including `--retry` (seconds or a date) and `--refresh`.
- Registered as Laravel's `errors::*` pages (401, 402, 403, 404, 419, 429, 500, 503, 4xx, 5xx) behind the application's own `resources/views/errors`; can be turned off.
- Config for brand name, logo (URL, path or data URI), light and dark color palettes, theme (`auto`, `light`, `dark`), home and contact links, estimated return time, date format, auto-refresh and per-page text.
- Estimated return time as a date (formatted in the app timezone, hidden once passed) or free text; falls back to the `--retry` date.
- Retry-After shown in words on 429, 503 and 5xx pages.
- Translations in `lang/en/messages.php`, publishable; right-to-left direction for Urdu, Arabic, Persian and other RTL locales.
- Self-contained pages: inline CSS and SVG, system fonts, no external requests.
- Accessibility: one `h1`, `main` landmark, decorative icons hidden from assistive technology, visible focus styles, reduced-motion and forced-colors support, readable contrast in both themes.
- Config values that reach CSS or links are sanitised (colors, `javascript:` URLs).
- Support for Laravel 12 and 13 on PHP 8.2+.

[1.0.2]: https://github.com/asimcreative/laravel-maintenance-page/releases/tag/v1.0.2
[1.0.1]: https://github.com/asimcreative/laravel-maintenance-page/releases/tag/v1.0.1
[1.0.0]: https://github.com/asimcreative/laravel-maintenance-page/releases/tag/v1.0.0
