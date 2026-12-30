<?php

declare(strict_types=1);

namespace AsimCreative\MaintenancePage;

use AsimCreative\MaintenancePage\Support\Sanitize;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Container\Container;
use Illuminate\Translation\Translator;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Builds the Page for a status code from the package config, the
 * translations and, when present, the exception being rendered.
 */
final class PageFactory
{
    private const DEFAULT_COLORS = [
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
    ];

    public function __construct(
        private readonly Container $container,
        private readonly Config $config,
        private readonly Translator $translator,
    ) {}

    /**
     * @param  array<string, mixed>  $data  View data: "exception" from Laravel's
     *                                      error handler, "retryAfter" from
     *                                      `php artisan down --render`.
     */
    public function make(int $code, array $data = []): Page
    {
        $exception = $data['exception'] ?? null;
        $retry = $this->retryAfter($data['retryAfter'] ?? null, $exception instanceof Throwable ? $exception : null);
        $brand = $this->string('brand.name') ?? 'Laravel';

        [$returnsAt, $returnText] = $code === 503 ? $this->estimatedReturn($retry) : [null, null];

        return new Page(
            code: $code,
            title: $this->text($code, 'title'),
            message: $this->denialMessage($code, $exception) ?? $this->text($code, 'message'),
            brandName: $brand,
            logoUrl: Sanitize::imageUrl($this->config->get('maintenance-page.brand.logo_url')),
            logoAlt: $this->string('brand.logo_alt') ?? $brand,
            logoHeight: max(16, (int) $this->config->get('maintenance-page.brand.logo_height', 40)),
            theme: $this->theme(),
            colors: $this->colors(),
            homeUrl: $code === 503 ? null : Sanitize::url($this->config->get('maintenance-page.home_url', '/')),
            backUrl: $code === 419 ? $this->previousUrl() : null,
            contactUrl: Sanitize::url($this->config->get('maintenance-page.contact.url')),
            contactLabel: $this->string('contact.label'),
            refreshSeconds: $this->refreshSeconds($code),
            returnsAt: $returnsAt,
            returnText: $returnText,
            dateFormat: $this->string('date_format') ?? 'D j M Y, H:i T',
            retryAfter: $returnsAt === null && $returnText === null ? $retry['seconds'] : null,
            locale: $this->translator->getLocale(),
        );
    }

    /**
     * Laravel's own 403 page prints the exception message, so the reason from
     * abort(403, '...') or a policy reaches the visitor. Keep that. No other
     * page does it: messages of other errors may hold internal details. Text
     * set in the config still wins.
     */
    private function denialMessage(int $code, mixed $exception): ?string
    {
        if ($code !== 403 || ! $exception instanceof HttpExceptionInterface || $this->override($code, 'message') !== null) {
            return null;
        }

        $message = trim($exception->getMessage());

        return $message === '' ? null : (string) $this->translator->get($message);
    }

    private function override(int $code, string $field): ?string
    {
        $override = $this->config->get("maintenance-page.pages.{$code}.{$field}");

        return is_string($override) && trim($override) !== '' ? $override : null;
    }

    private function text(int $code, string $field): string
    {
        if (($override = $this->override($code, $field)) !== null) {
            return $override;
        }

        $key = "maintenance::messages.{$code}.{$field}";

        if ($this->translator->has($key)) {
            return (string) $this->translator->get($key);
        }

        $family = intdiv($code, 100) === 5 ? '5xx' : '4xx';

        return $field === 'title'
            ? (Response::$statusTexts[$code] ?? 'Error')
            : (string) $this->translator->get("maintenance::messages.{$family}.message");
    }

    private function theme(): string
    {
        $theme = strtolower((string) $this->config->get('maintenance-page.theme', 'auto'));

        return in_array($theme, Page::THEMES, true) ? $theme : 'auto';
    }

    /**
     * @return array{light: array<string, string>, dark: array<string, string>}
     */
    private function colors(): array
    {
        $configured = (array) $this->config->get('maintenance-page.colors', []);
        $colors = self::DEFAULT_COLORS;

        foreach ($colors as $scheme => $palette) {
            foreach ($palette as $name => $default) {
                $colors[$scheme][$name] = Sanitize::color($configured[$scheme][$name] ?? null, $default);
            }
        }

        return $colors;
    }

    private function refreshSeconds(int $code): ?int
    {
        $seconds = (int) $this->config->get('maintenance-page.refresh.seconds', 0);
        $codes = array_map('intval', (array) $this->config->get('maintenance-page.refresh.codes', [503]));

        return $seconds > 0 && in_array($code, $codes, true) ? $seconds : null;
    }

    /**
     * @param  array{seconds: ?int, at: ?CarbonInterface}  $retry
     * @return array{0: ?CarbonInterface, 1: ?string}
     */
    private function estimatedReturn(array $retry): array
    {
        $value = $this->config->get('maintenance-page.estimated_return');

        if ($value instanceof DateTimeInterface || (is_string($value) && $this->looksLikeDate($value))) {
            $date = $this->parseDate($value);

            // "2026-12-31, around 6pm" starts like a date but is free text:
            // show it rather than dropping the whole line.
            if ($date !== null) {
                return [$this->future($date), null];
            }
        }

        if (is_string($value) && trim($value) !== '') {
            return [null, trim($value)];
        }

        return [$this->future($retry['at']), null];
    }

    /**
     * Read Retry-After from `down --retry` or the exception headers. It is
     * either a number of seconds or an HTTP date.
     *
     * @return array{seconds: ?int, at: ?CarbonInterface}
     */
    private function retryAfter(mixed $value, ?Throwable $exception): array
    {
        if (($value === null || $value === '') && $exception instanceof HttpExceptionInterface) {
            $headers = array_change_key_case($exception->getHeaders(), CASE_LOWER);
            $value = $headers['retry-after'] ?? null;
            $value = is_array($value) ? ($value[0] ?? null) : $value;
        }

        if (is_int($value) || (is_string($value) && ctype_digit(trim($value)))) {
            $seconds = (int) $value;

            return $seconds > 0 ? ['seconds' => $seconds, 'at' => null] : ['seconds' => null, 'at' => null];
        }

        if (is_string($value) && trim($value) !== '') {
            $at = $this->parseDate($value);

            if ($at !== null) {
                $seconds = (int) CarbonImmutable::now()->diffInSeconds($at, false);

                return ['seconds' => $seconds > 0 ? $seconds : null, 'at' => $at];
            }
        }

        return ['seconds' => null, 'at' => null];
    }

    private function looksLikeDate(string $value): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}/', trim($value)) === 1;
    }

    private function parseDate(DateTimeInterface|string $value): ?CarbonInterface
    {
        $timezone = (string) $this->config->get('app.timezone', 'UTC');

        try {
            $date = $value instanceof DateTimeInterface
                ? CarbonImmutable::instance($value)
                : CarbonImmutable::parse(trim($value), $timezone);
        } catch (Throwable) {
            return null;
        }

        return $date->setTimezone($timezone);
    }

    private function future(?CarbonInterface $date): ?CarbonInterface
    {
        return $date !== null && $date->isFuture() ? $date : null;
    }

    private function previousUrl(): ?string
    {
        if (! $this->container->bound('request') || ! $this->container->bound('url')) {
            return null;
        }

        try {
            $url = $this->container->make('url');
            $previous = $url->previous();
            // Without a Referer or a previous URL in the session, previous()
            // falls back to the site root, and the home button already links
            // there: two buttons to the same page would only confuse.
            $home = $url->to('/');
        } catch (Throwable) {
            return null;
        }

        if (! is_string($previous) || rtrim($previous, '/') === rtrim($home, '/')) {
            return null;
        }

        return Sanitize::url($previous);
    }

    private function string(string $key): ?string
    {
        $value = $this->config->get("maintenance-page.{$key}");

        return is_string($value) && trim($value) !== '' ? $value : null;
    }
}
