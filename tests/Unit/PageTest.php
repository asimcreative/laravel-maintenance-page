<?php

declare(strict_types=1);

namespace AsimCreative\MaintenancePage\Tests\Unit;

use AsimCreative\MaintenancePage\Page;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PageTest extends TestCase
{
    #[Test]
    public function it_exposes_the_language_tag_and_direction(): void
    {
        $this->assertSame('en-GB', $this->page(locale: 'en_GB')->lang());
        $this->assertSame('ltr', $this->page(locale: 'en')->dir());
        $this->assertSame('rtl', $this->page(locale: 'ur')->dir());
        $this->assertSame('rtl', $this->page(locale: 'ar_SA')->dir());
    }

    #[Test]
    public function a_script_in_the_locale_decides_the_direction(): void
    {
        $this->assertSame('ltr', $this->page(locale: 'ur_Latn')->dir());
        $this->assertSame('ltr', $this->page(locale: 'ur-Latn-PK')->dir());
        $this->assertSame('rtl', $this->page(locale: 'pa_Arab_PK')->dir());
        $this->assertSame('rtl', $this->page(locale: 'ur_Arab')->dir());
        $this->assertSame('ltr', $this->page(locale: 'zh_Hant_TW')->dir());
        $this->assertSame('rtl', $this->page(locale: 'ur_PK')->dir());
    }

    #[Test]
    public function it_maps_the_theme_to_a_color_scheme(): void
    {
        $this->assertSame('light dark', $this->page(theme: 'auto')->colorScheme());
        $this->assertSame('dark', $this->page(theme: 'dark')->colorScheme());
        $this->assertSame('light', $this->page(theme: 'light')->colorScheme());
    }

    #[Test]
    public function it_builds_css_variables_for_both_palettes(): void
    {
        $css = $this->page()->cssVariables();

        $this->assertStringContainsString(':root{--mp-accent:#111111;--mp-accent-text:#ffffff;}', $css);
        $this->assertStringContainsString('@media (prefers-color-scheme: dark){:root[data-theme="auto"]{--mp-accent:#eeeeee;--mp-accent-text:#000000;}}', $css);
        $this->assertStringContainsString(':root[data-theme="dark"]{--mp-accent:#eeeeee;', $css);
    }

    #[Test]
    public function it_formats_retry_after_for_humans(): void
    {
        $this->assertSame('1 minute 30 seconds', $this->page(retryAfter: 90)->retryAfterForHumans());
        $this->assertSame('2 hours', $this->page(retryAfter: 7200)->retryAfterForHumans());
        $this->assertNull($this->page(retryAfter: null)->retryAfterForHumans());
        $this->assertNull($this->page(retryAfter: 0)->retryAfterForHumans());
    }

    #[Test]
    public function it_formats_the_return_time(): void
    {
        $page = $this->page(returnsAt: CarbonImmutable::parse('2026-12-16 18:30:00', 'Asia/Karachi'));

        $this->assertSame('2026-12-16T18:30:00+05:00', $page->returnsAtIso());
        $this->assertSame('Wed 16 Dec 2026, 18:30 PKT', $page->returnsAtFormatted());
        $this->assertNull($this->page()->returnsAtIso());
    }

    private function page(
        string $locale = 'en',
        string $theme = 'auto',
        ?int $retryAfter = null,
        ?CarbonImmutable $returnsAt = null,
    ): Page {
        return new Page(
            code: 503,
            title: 'Title',
            message: 'Message',
            brandName: 'Brand',
            logoUrl: null,
            logoAlt: 'Brand',
            logoHeight: 40,
            theme: $theme,
            colors: [
                'light' => ['accent' => '#111111', 'accent_text' => '#ffffff'],
                'dark' => ['accent' => '#eeeeee', 'accent_text' => '#000000'],
            ],
            homeUrl: null,
            backUrl: null,
            contactUrl: null,
            contactLabel: null,
            refreshSeconds: null,
            returnsAt: $returnsAt,
            returnText: null,
            dateFormat: 'D j M Y, H:i T',
            retryAfter: $retryAfter,
            locale: $locale,
        );
    }
}
