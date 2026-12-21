<?php

declare(strict_types=1);

namespace AsimCreative\MaintenancePage;

use Carbon\CarbonInterface;
use Carbon\CarbonInterval;

/**
 * Everything a maintenance or error view needs, resolved from config,
 * translations and the exception. Views receive it as $page.
 */
final class Page
{
    public const THEMES = ['auto', 'light', 'dark'];

    private const RTL_SCRIPTS = ['adlm', 'arab', 'aran', 'hebr', 'mand', 'mend', 'nkoo', 'rohg', 'samr', 'syrc', 'thaa'];

    private const RTL_LANGUAGES = ['ar', 'arc', 'ckb', 'dv', 'fa', 'he', 'ks', 'ps', 'sd', 'ug', 'ur', 'yi'];

    /**
     * @param  array{light: array<string, string>, dark: array<string, string>}  $colors
     */
    public function __construct(
        public readonly int $code,
        public readonly string $title,
        public readonly string $message,
        public readonly string $brandName,
        public readonly ?string $logoUrl,
        public readonly string $logoAlt,
        public readonly int $logoHeight,
        public readonly string $theme,
        public readonly array $colors,
        public readonly ?string $homeUrl,
        public readonly ?string $backUrl,
        public readonly ?string $contactUrl,
        public readonly ?string $contactLabel,
        public readonly ?int $refreshSeconds,
        public readonly ?CarbonInterface $returnsAt,
        public readonly ?string $returnText,
        public readonly string $dateFormat,
        public readonly ?int $retryAfter,
        public readonly string $locale,
    ) {}

    /**
     * BCP 47 language tag for the lang attribute.
     */
    public function lang(): string
    {
        return str_replace('_', '-', $this->locale);
    }

    public function dir(): string
    {
        $parts = explode('-', strtolower($this->lang()));

        // A four letter script subtag decides over the usual script of the
        // language: "ur-Latn" is Roman Urdu, "pa-Arab" is Shahmukhi Punjabi.
        if (preg_match('/^[a-z]{4}$/', $parts[1] ?? '') === 1) {
            return in_array($parts[1], self::RTL_SCRIPTS, true) ? 'rtl' : 'ltr';
        }

        return in_array($parts[0], self::RTL_LANGUAGES, true) ? 'rtl' : 'ltr';
    }

    public function colorScheme(): string
    {
        return $this->theme === 'auto' ? 'light dark' : $this->theme;
    }

    public function isMaintenance(): bool
    {
        return $this->code === 503;
    }

    public function returnsAtIso(): ?string
    {
        return $this->returnsAt?->toIso8601String();
    }

    public function returnsAtFormatted(): ?string
    {
        return $this->returnsAt?->locale($this->locale)->translatedFormat($this->dateFormat);
    }

    /**
     * "1 minute 30 seconds" style text for the Retry-After value.
     */
    public function retryAfterForHumans(): ?string
    {
        if ($this->retryAfter === null || $this->retryAfter <= 0) {
            return null;
        }

        return CarbonInterval::seconds($this->retryAfter)->cascade()->locale($this->locale)->forHumans();
    }

    /**
     * The CSS custom properties for both palettes. Every value has been
     * through Sanitize::color(), so it is safe to print unescaped.
     */
    public function cssVariables(): string
    {
        $light = $this->declarations($this->colors['light']);
        $dark = $this->declarations($this->colors['dark']);

        return ":root{{$light}}\n"
            ."@media (prefers-color-scheme: dark){:root[data-theme=\"auto\"]{{$dark}}}\n"
            .":root[data-theme=\"dark\"]{{$dark}}";
    }

    /**
     * @param  array<string, string>  $palette
     */
    private function declarations(array $palette): string
    {
        $css = '';

        foreach ($palette as $name => $value) {
            $css .= '--mp-'.str_replace('_', '-', $name).':'.$value.';';
        }

        return $css;
    }
}
