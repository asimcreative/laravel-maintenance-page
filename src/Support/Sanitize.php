<?php

declare(strict_types=1);

namespace AsimCreative\MaintenancePage\Support;

/**
 * Guards the few config values that end up inside CSS or an href.
 */
final class Sanitize
{
    private const COLOR_PATTERN = '/^(?:#[0-9a-f]{3,4}|#[0-9a-f]{6}|#[0-9a-f]{8}|(?:rgba?|hsla?|oklch|oklab)\(\s*[0-9a-z.,%\s\/+-]+\))$/i';

    private const SAFE_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    /**
     * Return the color when it is a plain hex, rgb(), hsl(), oklch() or
     * oklab() value, otherwise the fallback. Nothing else can reach CSS.
     */
    public static function color(mixed $value, string $fallback): string
    {
        if (! is_string($value)) {
            return $fallback;
        }

        $value = trim($value);

        return preg_match(self::COLOR_PATTERN, $value) === 1 ? $value : $fallback;
    }

    /**
     * Return the URL when it is relative or uses http, https, mailto or
     * tel, otherwise null (so "javascript:" links are never rendered).
     */
    public static function url(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        // Strip control characters and whitespace browsers ignore when
        // parsing the scheme, e.g. "java\tscript:".
        $probe = preg_replace('/[\x00-\x20\x7f]+/', '', $value) ?? '';

        if (preg_match('/^([a-z][a-z0-9+.-]*):/i', $probe, $match) === 1) {
            return in_array(strtolower($match[1]), self::SAFE_SCHEMES, true) ? $value : null;
        }

        return $value;
    }

    /**
     * Same rules as url(), plus data:image URIs, for the logo.
     */
    public static function imageUrl(mixed $value): ?string
    {
        if (is_string($value) && preg_match('#^data:image/(?:png|gif|jpe?g|webp|avif|svg\+xml)[;,]#i', trim($value)) === 1) {
            return trim($value);
        }

        return self::url($value);
    }
}
