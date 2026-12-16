<?php

declare(strict_types=1);

namespace AsimCreative\MaintenancePage\Tests\Feature;

use AsimCreative\MaintenancePage\Page;
use AsimCreative\MaintenancePage\Tests\TestCase;
use Illuminate\Support\Facades\View;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class RenderViewsTest extends TestCase
{
    /**
     * @return iterable<string, array{string, int, string, string}>
     */
    public static function pages(): iterable
    {
        yield '503' => ['maintenance::503', 503, 'We’ll be right back', 'scheduled maintenance'];
        yield '404' => ['maintenance::404', 404, 'Page not found', 'does not exist'];
        yield '419' => ['maintenance::419', 419, 'Page expired', 'session timed out'];
        yield '429' => ['maintenance::429', 429, 'Too many requests', 'wait a moment'];
        yield '500' => ['maintenance::500', 500, 'Something went wrong', 'unexpected error'];
        yield '4xx' => ['maintenance::4xx', 400, 'Bad Request', 'could not be completed'];
        yield '5xx' => ['maintenance::5xx', 500, 'Something went wrong', 'unexpected error'];
    }

    #[Test]
    #[DataProvider('pages')]
    public function each_page_renders_with_its_code_title_and_message(string $view, int $code, string $title, string $message): void
    {
        $html = View::make($view)->render();

        $this->assertStringStartsWith('<!DOCTYPE html>', ltrim(preg_replace('/^\s*<\?php.*?\?>/s', '', $html) ?? $html));
        $this->assertStringContainsString('<html lang="en" dir="ltr" data-theme="auto">', $html);
        $this->assertStringContainsString('<span class="mp-sr-only">Status code</span> '.$code, $html);
        $this->assertStringContainsString(e($title), $html);
        $this->assertStringContainsString($message, $html);
        $this->assertStringContainsString('<title>'.e($title).' ('.$code.') | Acme Store</title>', $html);
        $this->assertStringContainsString('Acme Store', $html);
    }

    #[Test]
    #[DataProvider('pages')]
    public function each_page_is_self_contained(string $view, int $code, string $title, string $message): void
    {
        $html = View::make($view)->render();

        $this->assertStringNotContainsString('<link', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('@import', $html);
        $this->assertStringNotContainsString('url(', $html);
        $this->assertDoesNotMatchRegularExpression('/src="(?:https?:)?\/\//', $html);
    }

    #[Test]
    #[DataProvider('pages')]
    public function each_page_has_accessible_structure(string $view, int $code, string $title, string $message): void
    {
        $html = View::make($view)->render();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertSame(1, substr_count($html, '<main'));
        $this->assertStringContainsString('<main class="mp-card" aria-labelledby="mp-title">', $html);
        $this->assertStringContainsString('<h1 id="mp-title">', $html);
        $this->assertStringContainsString('<meta name="viewport" content="width=device-width, initial-scale=1">', $html);
        $this->assertStringContainsString('<div class="mp-icon mp-icon-', $html);
        $this->assertStringContainsString('aria-hidden="true"', $html);
        $this->assertStringContainsString('focusable="false"', $html);
        $this->assertStringContainsString('prefers-reduced-motion', $html);
        $this->assertStringContainsString('a:focus-visible', $html);
        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $html);
    }

    #[Test]
    public function the_maintenance_page_hides_the_home_link_and_auto_refreshes(): void
    {
        $html = View::make('maintenance::503')->render();

        $this->assertStringNotContainsString('Back to homepage', $html);
        $this->assertStringContainsString('<meta http-equiv="refresh" content="30">', $html);
        $this->assertStringContainsString('checks again automatically every 30 seconds', $html);
    }

    #[Test]
    public function error_pages_link_home_and_do_not_refresh(): void
    {
        $html = View::make('maintenance::404')->render();

        $this->assertStringContainsString('<a class="mp-button" href="/">Back to homepage</a>', $html);
        $this->assertStringNotContainsString('http-equiv="refresh"', $html);
    }

    #[Test]
    public function generic_pages_take_the_code_from_the_exception(): void
    {
        $html = View::make('maintenance::4xx', ['exception' => new HttpException(403)])->render();
        $this->assertStringContainsString('Forbidden (403)', $html);

        $html = View::make('maintenance::5xx', ['exception' => new HttpException(502)])->render();
        $this->assertStringContainsString('Bad Gateway (502)', $html);

        // An exception from the wrong family is ignored.
        $html = View::make('maintenance::4xx', ['exception' => new HttpException(502)])->render();
        $this->assertStringContainsString('Bad Request (400)', $html);
    }

    #[Test]
    public function the_429_page_shows_the_retry_after_header(): void
    {
        $html = View::make('maintenance::429', [
            'exception' => new HttpException(429, 'Too Many Attempts.', null, ['Retry-After' => 90]),
        ])->render();

        $this->assertStringContainsString('Please try again in 1 minute 30 seconds.', $html);
    }

    #[Test]
    public function the_419_page_offers_a_way_back(): void
    {
        $this->app['request']->headers->set('referer', 'http://localhost/checkout');

        $html = View::make('maintenance::419')->render();

        $this->assertStringContainsString('href="http://localhost/checkout">Go back</a>', $html);
    }

    #[Test]
    public function a_page_object_passed_in_is_used_as_is(): void
    {
        $page = $this->app->make(\AsimCreative\MaintenancePage\PageFactory::class)->make(404);
        $custom = new Page(...array_merge(get_object_vars($page), ['title' => 'Lost in space']));

        $html = View::make('maintenance::404', ['page' => $custom])->render();

        $this->assertStringContainsString('<h1 id="mp-title">Lost in space</h1>', $html);
    }

    #[Test]
    public function right_to_left_locales_set_the_direction(): void
    {
        $this->app->setLocale('ur');

        $html = View::make('maintenance::404')->render();

        $this->assertStringContainsString('<html lang="ur" dir="rtl"', $html);
    }
}
