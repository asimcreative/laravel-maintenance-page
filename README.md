# Laravel Maintenance Page: branded, accessible maintenance and error pages for Laravel

Laravel Maintenance Page is a free, open-source package for Laravel 12 and 13 that replaces the default 503 maintenance page and the 404, 419, 429 and 500 error pages (and every other 4xx and 5xx) with clean, accessible pages that carry your brand. It is built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).

[![CI](https://github.com/asimcreative/laravel-maintenance-page/actions/workflows/ci.yml/badge.svg)](https://github.com/asimcreative/laravel-maintenance-page/actions/workflows/ci.yml) [![Latest Version](https://img.shields.io/packagist/v/asimcreative/laravel-maintenance-page.svg)](https://packagist.org/packages/asimcreative/laravel-maintenance-page) [![Total Downloads](https://img.shields.io/packagist/dt/asimcreative/laravel-maintenance-page.svg)](https://packagist.org/packages/asimcreative/laravel-maintenance-page) [![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net) [![Laravel](https://img.shields.io/badge/laravel-12.x%20%7C%2013.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com) [![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg?style=flat-square)](LICENSE)

```bash
composer require asimcreative/laravel-maintenance-page
```

Laravel's default "Service Unavailable" page tells visitors nothing and looks like nobody is home. This package replaces the 503, 404, 419, 429 and 500 pages (and every other 4xx and 5xx) with clean, branded pages: your name or logo, your colors, a contact link, when you expect to be back, and an auto-refresh so visitors land on the site the moment it returns. Light and dark themes, no external fonts, scripts or stylesheets.

```bash
php artisan down --render="maintenance::503" --retry=1800
```

![Laravel Maintenance Page: the default 503 maintenance page in the light theme, with the brand name, a "We'll be right back" heading and an auto-refresh notice](docs/screenshot.png)

## Features

- Pages for **503** (maintenance), **404**, **419**, **429**, **500**, plus generic **4xx** and **5xx**
- Works with `php artisan down --render="maintenance::503"`, `--retry` and `--refresh`
- Replaces Laravel's default error pages automatically; your own `resources/views/errors` still win
- Brand name or logo, light and dark palettes, `auto` / `light` / `dark` theme
- Contact link, home link, estimated return time (date or free text), auto-refresh
- Shows `Retry-After` in words ("Please try again in 1 minute 30 seconds.")
- Self-contained: inline CSS and SVG, system fonts, zero external requests
- Accessible: semantic landmarks, one `h1`, visible focus, reduced motion, forced colors, AA contrast
- Translatable, with right-to-left support for Urdu, Arabic and Persian
- Publishable Blade views, config and translations
- Laravel 12 and 13, PHP 8.2+

## Installation

```bash
composer require asimcreative/laravel-maintenance-page
```

The service provider is registered automatically. From now on Laravel renders these pages for HTTP errors (when `APP_DEBUG=false`).

Publish the config to brand the pages:

```bash
php artisan vendor:publish --tag=maintenance-page-config
```

Optionally publish the views or the translations to change markup or wording:

```bash
php artisan vendor:publish --tag=maintenance-page-views   # resources/views/vendor/maintenance
php artisan vendor:publish --tag=maintenance-page-lang    # lang/vendor/maintenance
```

## Configuration

`config/maintenance-page.php`:

```php
return [
    'brand' => [
        'name' => env('MAINTENANCE_PAGE_BRAND', env('APP_NAME', 'Laravel')),
        'logo_url' => env('MAINTENANCE_PAGE_LOGO'),   // URL, "/images/logo.svg" or data: URI
        'logo_alt' => null,                           // defaults to the brand name
        'logo_height' => 40,
    ],

    'theme' => env('MAINTENANCE_PAGE_THEME', 'auto'), // auto, light or dark

    'colors' => [
        'light' => [
            'accent' => '#4f46e5', 'accent_text' => '#ffffff',
            'background' => '#f8fafc', 'surface' => '#ffffff',
            'text' => '#0f172a', 'muted' => '#475569', 'border' => '#e2e8f0',
        ],
        'dark' => [
            'accent' => '#a5b4fc', 'accent_text' => '#0b1120',
            'background' => '#0b1120', 'surface' => '#111827',
            'text' => '#f1f5f9', 'muted' => '#94a3b8', 'border' => '#1f2937',
        ],
    ],

    'home_url' => '/',                                 // null hides the button
    'contact' => [
        'url' => env('MAINTENANCE_PAGE_CONTACT'),      // mailto:, tel:, https:// or a path
        'label' => null,                               // defaults to "Contact support"
    ],

    'estimated_return' => env('MAINTENANCE_PAGE_RETURN_AT'), // "2026-12-16 18:00" or "in about an hour"
    'date_format' => 'D j M Y, H:i T',

    'refresh' => [
        'seconds' => (int) env('MAINTENANCE_PAGE_REFRESH', 30), // 0 disables
        'codes' => [503],
    ],

    'pages' => [
        503 => ['title' => 'Upgrading our servers', 'message' => 'New features are on the way.'],
    ],

    'register_error_pages' => true,
];
```

| key | what it does |
|-----|--------------|
| `brand.name` | Shown at the top (when there is no logo), in the `<title>` and the footer |
| `brand.logo_url` | Logo image. Use a `data:image/...` URI if you want the page to make zero requests |
| `theme` | `auto` follows the visitor's system setting; `light` or `dark` force a palette |
| `colors.*` | Hex, `rgb()`, `hsl()`, `oklch()` or `oklab()`; anything else falls back to the default |
| `home_url` | "Back to homepage" button. Never shown on the 503 page |
| `contact.url` / `contact.label` | Secondary button on every page. Only `http(s)`, `mailto:`, `tel:` and relative URLs are rendered |
| `estimated_return` | A date (ISO 8601 or `Y-m-d H:i`, read in `app.timezone`) or free text. Dates in the past are hidden |
| `date_format` | PHP date format for the return time, translated with Carbon |
| `refresh.seconds` / `refresh.codes` | Meta refresh interval and the pages that use it. The page says it refreshes |
| `pages.{code}.title` / `.message` | Replace the text of one page |
| `register_error_pages` | Use these pages for Laravel's `errors::*` views |

## Usage

### Maintenance mode

```bash
# Prerender the page into storage/framework/down
php artisan down --render="maintenance::503"

# Tell visitors (and crawlers) when to come back
php artisan down --render="maintenance::503" --retry=1800              # "Please try again in 30 minutes."
php artisan down --render="maintenance::503" --retry="2026-12-16 18:00" # "Expected back by Wed 16 Dec 2026, 18:00 PKT"

# Let Laravel send a Refresh header as well
php artisan down --render="maintenance::503" --refresh=15

php artisan up
```

With `--render`, the page is rendered once, when `down` runs, and served straight from `storage/framework/maintenance.php` before the framework boots. Config changes made after that need another `php artisan down`. Without `--render`, Laravel throws a 503 and the error handler renders the same page, so `php artisan down --retry=60` alone also gets the branded page.

To set the return time without `--retry`:

```dotenv
MAINTENANCE_PAGE_RETURN_AT="2026-12-16 18:00"
# or
MAINTENANCE_PAGE_RETURN_AT="after the database upgrade, around an hour"
```

### Error pages

Nothing to do. With `register_error_pages` on, Laravel finds these views when it looks up `errors::404`, `errors::500` and so on, in this order:

1. your application's `resources/views/errors/{code}.blade.php`
2. this package (401, 402, 403, 404, 419, 429, 500, 503, 4xx, 5xx)
3. Laravel's built-in pages

As on Laravel's own 403 page, the reason given with `abort(403, 'Your plan has expired.')` or by a policy is shown to the visitor. Set `pages.403.message` in the config to always show your own text. Other pages never print the exception message.

JSON requests still get Laravel's JSON error response. With `APP_DEBUG=true`, Laravel shows its debug page for exceptions, as usual.

To use one page inside your own error view:

```blade
{{-- resources/views/errors/404.blade.php --}}
@include('maintenance::404')
```

### Customising the markup

After `php artisan vendor:publish --tag=maintenance-page-views`, edit the files in `resources/views/vendor/maintenance`:

| view | used for |
|------|----------|
| `layout.blade.php` | HTML document, inline CSS, brand, actions, footer |
| `503.blade.php` | maintenance; return time / retry details |
| `404.blade.php`, `419.blade.php`, `429.blade.php`, `500.blade.php` | specific errors |
| `4xx.blade.php`, `5xx.blade.php` | any other client or server error |

Each page extends the layout and fills the `icon`, `details` and `actions` sections. Every view gets a `$page` object (`AsimCreative\MaintenancePage\Page`) with:

| property / method | value |
|-------------------|-------|
| `code`, `title`, `message` | status code and resolved text |
| `brandName`, `logoUrl`, `logoAlt`, `logoHeight` | brand |
| `theme`, `colorScheme()`, `cssVariables()` | theme and palette (`--mp-accent`, `--mp-background`, ...) |
| `homeUrl`, `backUrl`, `contactUrl`, `contactLabel` | links (`backUrl` on 419 only) |
| `refreshSeconds` | auto-refresh interval or `null` |
| `returnsAt`, `returnsAtIso()`, `returnsAtFormatted()`, `returnText` | estimated return time (503 only) |
| `retryAfter`, `retryAfterForHumans()` | Retry-After in seconds and in words |
| `lang()`, `dir()` | `lang` and `dir` attributes |

You can also render a page yourself, from a controller or a test:

```php
return response()->view('maintenance::503', [], 503);

$page = app(\AsimCreative\MaintenancePage\PageFactory::class)->make(404);
```

### Translations

All text lives in `lang/en/messages.php`. Publish it with `--tag=maintenance-page-lang` and add a locale directory, for example `lang/vendor/maintenance/ur/messages.php`. Pages render in the app locale; for right-to-left languages the document gets `dir="rtl"`. A script in the locale counts too: `ur_Latn` (Roman Urdu) stays left-to-right and `pa_Arab` is right-to-left.

## Accessibility

- `lang` and `dir` on `<html>`, a `main` landmark labelled by the single `h1`
- The status code is announced as "Status code 404"; icons are `aria-hidden` and not focusable
- Buttons are at least 44px tall with a visible `:focus-visible` outline
- Default palettes meet WCAG AA contrast in both themes
- Animation only runs when `prefers-reduced-motion` allows it; `forced-colors` keeps buttons visible
- Auto-refresh is announced on the page and can be disabled (`refresh.seconds = 0`)

## FAQ

### Is Laravel Maintenance Page free?

Yes. It is open source under the MIT License and installs from Packagist with `composer require asimcreative/laravel-maintenance-page`. The service provider is registered automatically.

### Which Laravel and PHP versions are supported?

Laravel 12 and 13 on PHP 8.2 or newer. CI runs the tests on PHP 8.2, 8.3 and 8.4 with Laravel 12, on PHP 8.3 and 8.4 with Laravel 13, and once with the lowest allowed dependency versions.

### How do I show the maintenance page with `php artisan down`?

Run `php artisan down --render="maintenance::503" --retry=1800`. The page shows the `Retry-After` time in words and can refresh itself, so visitors land on the site again as soon as it is back.

### Will it override my own error views?

No. Views in your own `resources/views/errors` folder still win; the package only replaces Laravel's default error pages. The pages are used for HTTP errors when `APP_DEBUG=false`.

### Does it load external fonts, scripts or stylesheets?

No. The pages use inline CSS and SVG with system fonts and make no external requests, so they still render when your CDN or asset build is down.

### Can I translate the pages into Urdu or other right-to-left languages?

Yes. All text goes through Laravel's translator (English ships with the package), and the pages switch to a right-to-left layout for Urdu, Arabic, Persian and other RTL locales. Publish the translations with `--tag=maintenance-page-lang` to add your own.

## Testing

```bash
composer install
composer test
```

The suite renders every view, checks config overrides, sanitising, accessibility markup and the absence of external assets, and runs `php artisan down --render="maintenance::503"` / `up` against real requests with Orchestra Testbench.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

The MIT License (MIT). See [LICENSE](LICENSE).

Built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).
