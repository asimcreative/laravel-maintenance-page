<?php

declare(strict_types=1);

namespace AsimCreative\MaintenancePage\Tests\Unit;

use AsimCreative\MaintenancePage\Support\Sanitize;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SanitizeTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function validColors(): iterable
    {
        yield 'short hex' => ['#fff'];
        yield 'hex with alpha' => ['#ffff'];
        yield 'long hex' => ['#4F46E5'];
        yield 'long hex with alpha' => ['#4f46e5cc'];
        yield 'rgb commas' => ['rgb(79, 70, 229)'];
        yield 'rgb space syntax with alpha' => ['rgb(79 70 229 / 80%)'];
        yield 'hsl' => ['hsl(243deg 75% 59%)'];
        yield 'oklch' => ['oklch(0.51 0.23 277)'];
    }

    #[Test]
    #[DataProvider('validColors')]
    public function it_accepts_plain_color_values(string $color): void
    {
        $this->assertSame($color, Sanitize::color($color, '#000'));
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidColors(): iterable
    {
        yield 'css injection' => ['red;}</style><script>alert(1)</script>'];
        yield 'declaration break' => ['#fff; background: url(https://evil.test/x.png)'];
        yield 'url()' => ['url(https://evil.test/x.png)'];
        yield 'var()' => ['var(--x)'];
        yield 'nested function' => ['rgb(calc(1) 2 3)'];
        yield 'bad hex length' => ['#12345'];
        yield 'named color' => ['rebeccapurple'];
        yield 'empty' => [''];
        yield 'null' => [null];
        yield 'array' => [['#fff']];
    }

    #[Test]
    #[DataProvider('invalidColors')]
    public function it_falls_back_for_anything_else(mixed $color): void
    {
        $this->assertSame('#000', Sanitize::color($color, '#000'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function safeUrls(): iterable
    {
        yield 'https' => ['https://example.com/help'];
        yield 'http' => ['http://example.com'];
        yield 'mailto' => ['mailto:support@example.com'];
        yield 'tel' => ['tel:+923001234567'];
        yield 'relative path' => ['/contact'];
        yield 'root' => ['/'];
        yield 'fragment' => ['#help'];
        yield 'protocol relative' => ['//example.com/help'];
    }

    #[Test]
    #[DataProvider('safeUrls')]
    public function it_keeps_safe_urls(string $url): void
    {
        $this->assertSame($url, Sanitize::url($url));
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function unsafeUrls(): iterable
    {
        yield 'javascript' => ['javascript:alert(1)'];
        yield 'mixed case javascript' => ['JaVaScRiPt:alert(1)'];
        yield 'javascript with a tab' => ["java\tscript:alert(1)"];
        yield 'leading spaces' => ['   javascript:alert(1)'];
        yield 'data' => ['data:text/html;base64,PHNjcmlwdD4='];
        yield 'vbscript' => ['vbscript:msgbox(1)'];
        yield 'empty' => [''];
        yield 'null' => [null];
    }

    #[Test]
    #[DataProvider('unsafeUrls')]
    public function it_drops_unsafe_urls(mixed $url): void
    {
        $this->assertNull(Sanitize::url($url));
    }

    #[Test]
    public function image_urls_also_allow_data_image_uris(): void
    {
        $svg = 'data:image/svg+xml;base64,PHN2Zy8+';

        $this->assertSame($svg, Sanitize::imageUrl($svg));
        $this->assertSame('/logo.svg', Sanitize::imageUrl('/logo.svg'));
        $this->assertNull(Sanitize::imageUrl('data:text/html;base64,PHN2Zy8+'));
        $this->assertNull(Sanitize::imageUrl('javascript:alert(1)'));
    }
}
