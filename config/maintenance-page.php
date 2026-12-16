<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Brand
    |--------------------------------------------------------------------------
    |
    | Shown at the top of every page and in the footer. Without a logo the
    | brand name is shown as text. Use an absolute URL, a path such as
    | "/images/logo.svg", or a data: URI for a page with zero requests.
    |
    */

    'brand' => [
        'name' => env('MAINTENANCE_PAGE_BRAND', env('APP_NAME', 'Laravel')),
        'logo_url' => env('MAINTENANCE_PAGE_LOGO'),
        'logo_alt' => null, // defaults to the brand name
        'logo_height' => 40, // pixels
    ],

    /*
    |--------------------------------------------------------------------------
    | Theme
    |--------------------------------------------------------------------------
    |
    | "auto" follows the visitor's system preference, "light" and "dark"
    | force one palette. Colors accept hex, rgb(), hsl() or oklch() values;
    | anything else falls back to the default for that slot.
    |
    */

    'theme' => env('MAINTENANCE_PAGE_THEME', 'auto'),

    'colors' => [
        'light' => [
            'accent' => '#4f46e5',
            'accent_text' => '#ffffff',
            'background' => '#f8fafc',
            'surface' => '#ffffff',
            'text' => '#0f172a',
            'muted' => '#475569',
            'border' => '#e2e8f0',
        ],
        'dark' => [
            'accent' => '#a5b4fc',
            'accent_text' => '#0b1120',
            'background' => '#0b1120',
            'surface' => '#111827',
            'text' => '#f1f5f9',
            'muted' => '#94a3b8',
            'border' => '#1f2937',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Links
    |--------------------------------------------------------------------------
    |
    | A "back to homepage" button (hidden on the 503 page, where the whole
    | site is down) and an optional contact link. Only http(s), mailto:,
    | tel: and relative URLs are rendered.
    |
    */

    'home_url' => '/',

    'contact' => [
        'url' => env('MAINTENANCE_PAGE_CONTACT'), // e.g. mailto:support@example.com
        'label' => null, // defaults to the translated "Contact support"
    ],

    /*
    |--------------------------------------------------------------------------
    | Estimated return time (503)
    |--------------------------------------------------------------------------
    |
    | Either a date and time ("2026-12-16 18:00", ISO 8601 with or without
    | an offset) which is formatted with "date_format" in the app timezone
    | and hidden once it has passed, or free text such as "in about an hour".
    |
    | When empty, a date given with `php artisan down --retry=...` is used.
    |
    */

    'estimated_return' => env('MAINTENANCE_PAGE_RETURN_AT'),

    'date_format' => 'D j M Y, H:i T',

    /*
    |--------------------------------------------------------------------------
    | Auto-refresh
    |--------------------------------------------------------------------------
    |
    | Pages listed in "codes" reload themselves every "seconds" with a
    | meta refresh, and say so on the page. Set seconds to 0 to disable.
    |
    */

    'refresh' => [
        'seconds' => (int) env('MAINTENANCE_PAGE_REFRESH', 30),
        'codes' => [503],
    ],

    /*
    |--------------------------------------------------------------------------
    | Page text
    |--------------------------------------------------------------------------
    |
    | Override the title or message of a page. Null uses the translation in
    | lang/vendor/maintenance/{locale}/messages.php (publishable).
    |
    */

    'pages' => [
        // 503 => ['title' => 'Upgrading our servers', 'message' => 'Back shortly.'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Use as Laravel's error pages
    |--------------------------------------------------------------------------
    |
    | When true, these views answer Laravel's errors::* lookups (404, 419,
    | 429, 500, 503, any other 4xx and 5xx). Your own views in
    | resources/views/errors still take precedence.
    |
    */

    'register_error_pages' => true,

];
