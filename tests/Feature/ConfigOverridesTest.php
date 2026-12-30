<?php

declare(strict_types=1);

namespace AsimCreative\MaintenancePage\Tests\Feature;

use AsimCreative\MaintenancePage\Tests\TestCase;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\Test;

final class ConfigOverridesTest extends TestCase
{
    #[Test]
    public function the_brand_name_is_shown_when_there_is_no_logo(): void
    {
        $html = $this->renderPage('maintenance::404', ['brand.name' => 'Asim & Co']);

        $this->assertStringContainsString('<span class="mp-brand-name">Asim &amp; Co</span>', $html);
        $this->assertStringContainsString('&copy; '.date('Y').' Asim &amp; Co', $html);
    }

    #[Test]
    public function a_logo_replaces_the_brand_name(): void
    {
        $html = $this->renderPage('maintenance::503', [
            'brand.logo_url' => 'https://cdn.example.com/logo.svg',
            'brand.logo_alt' => 'Acme logo',
            'brand.logo_height' => 56,
        ]);

        $this->assertStringContainsString('<img src="https://cdn.example.com/logo.svg" alt="Acme logo" height="56">', $html);
        $this->assertStringNotContainsString('class="mp-brand-name"', $html);
    }

    #[Test]
    public function the_logo_alt_defaults_to_the_brand_name(): void
    {
        $html = $this->renderPage('maintenance::503', ['brand.logo_url' => '/logo.png']);

        $this->assertStringContainsString('alt="Acme Store"', $html);
    }

    #[Test]
    public function an_unsafe_logo_url_is_ignored(): void
    {
        $html = $this->renderPage('maintenance::503', ['brand.logo_url' => 'javascript:alert(1)']);

        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    #[Test]
    public function colors_are_written_as_css_variables(): void
    {
        $html = $this->renderPage('maintenance::404', [
            'colors.light.accent' => '#0f766e',
            'colors.dark.background' => 'rgb(2 6 23)',
        ]);

        $this->assertStringContainsString('--mp-accent:#0f766e;', $html);
        $this->assertStringContainsString('--mp-background:rgb(2 6 23);', $html);
    }

    #[Test]
    public function invalid_colors_fall_back_to_the_defaults(): void
    {
        $html = $this->renderPage('maintenance::404', [
            'colors.light.accent' => 'red;}</style><script>alert(1)</script>',
        ]);

        $this->assertStringContainsString('--mp-accent:#4f46e5;', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    #[Test]
    public function the_theme_can_be_forced(): void
    {
        $dark = $this->renderPage('maintenance::404', ['theme' => 'dark']);
        $this->assertStringContainsString('data-theme="dark"', $dark);
        $this->assertStringContainsString('<meta name="color-scheme" content="dark">', $dark);

        $light = $this->renderPage('maintenance::404', ['theme' => 'light']);
        $this->assertStringContainsString('data-theme="light"', $light);

        $unknown = $this->renderPage('maintenance::404', ['theme' => 'neon']);
        $this->assertStringContainsString('data-theme="auto"', $unknown);
        $this->assertStringContainsString('<meta name="color-scheme" content="light dark">', $unknown);
    }

    #[Test]
    public function a_contact_link_is_rendered_with_a_custom_label(): void
    {
        $html = $this->renderPage('maintenance::500', [
            'contact.url' => 'mailto:help@example.com',
            'contact.label' => 'Email us',
        ]);

        $this->assertStringContainsString('<a class="mp-button mp-button-secondary" href="mailto:help@example.com">Email us</a>', $html);
    }

    #[Test]
    public function the_contact_label_defaults_to_the_translation(): void
    {
        $html = $this->renderPage('maintenance::503', ['contact.url' => 'https://status.example.com']);

        $this->assertStringContainsString('href="https://status.example.com">Contact support</a>', $html);
    }

    #[Test]
    public function an_unsafe_contact_url_is_not_rendered(): void
    {
        $html = $this->renderPage('maintenance::500', ['contact.url' => 'javascript:alert(1)']);

        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('Contact support', $html);
    }

    #[Test]
    public function the_home_link_can_point_elsewhere_or_be_removed(): void
    {
        $html = $this->renderPage('maintenance::404', ['home_url' => 'https://www.asimsaleem.dev']);
        $this->assertStringContainsString('href="https://www.asimsaleem.dev">Back to homepage</a>', $html);

        $html = $this->renderPage('maintenance::404', ['home_url' => null]);
        $this->assertStringNotContainsString('Back to homepage', $html);
        $this->assertStringNotContainsString('class="mp-actions"', $html);
    }

    #[Test]
    public function an_estimated_return_date_is_formatted_in_the_app_timezone(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-16 10:00:00', 'UTC'));
        $this->app['config']->set('app.timezone', 'Asia/Karachi');

        $html = $this->renderPage('maintenance::503', ['estimated_return' => '2026-12-16T13:30:00+00:00']);

        $this->assertStringContainsString(
            'Expected back by <time datetime="2026-12-16T18:30:00+05:00"><strong>Wed 16 Dec 2026, 18:30 PKT</strong></time>',
            $html,
        );
    }

    #[Test]
    public function a_date_without_an_offset_is_read_in_the_app_timezone(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-16 10:00:00', 'UTC'));
        $this->app['config']->set('app.timezone', 'Asia/Karachi');

        $html = $this->renderPage('maintenance::503', ['estimated_return' => '2026-12-16 18:00']);

        $this->assertStringContainsString('datetime="2026-12-16T18:00:00+05:00"', $html);
    }

    #[Test]
    public function the_date_format_is_configurable(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-16 10:00:00', 'UTC'));

        $html = $this->renderPage('maintenance::503', [
            'estimated_return' => '2026-12-16 15:45',
            'date_format' => 'g:i A',
        ]);

        $this->assertStringContainsString('<strong>3:45 PM</strong>', $html);
    }

    #[Test]
    public function a_past_return_date_is_hidden(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-16 10:00:00', 'UTC'));

        $html = $this->renderPage('maintenance::503', ['estimated_return' => '2026-12-16 09:00']);

        $this->assertStringNotContainsString('Expected back', $html);
        $this->assertStringNotContainsString('class="mp-details"', $html);
    }

    #[Test]
    public function free_text_return_times_are_shown_as_written(): void
    {
        $html = $this->renderPage('maintenance::503', ['estimated_return' => 'in about an hour']);

        $this->assertStringContainsString('Expected back: in about an hour', $html);
        $this->assertStringNotContainsString('<time', $html);
    }

    #[Test]
    public function free_text_that_starts_with_a_date_is_not_dropped(): void
    {
        $html = $this->renderPage('maintenance::503', ['estimated_return' => '2026-12-31, around 6 in the evening']);

        $this->assertStringContainsString('Expected back: 2026-12-31, around 6 in the evening', $html);
        $this->assertStringNotContainsString('<time', $html);
    }

    #[Test]
    public function the_return_time_is_only_shown_on_the_maintenance_page(): void
    {
        $html = $this->renderPage('maintenance::500', ['estimated_return' => 'in about an hour']);

        $this->assertStringNotContainsString('Expected back', $html);
    }

    #[Test]
    public function auto_refresh_interval_and_pages_are_configurable(): void
    {
        $html = $this->renderPage('maintenance::503', ['refresh.seconds' => 1]);
        $this->assertStringContainsString('<meta http-equiv="refresh" content="1">', $html);
        $this->assertStringContainsString('every 1 second.', $html);

        $html = $this->renderPage('maintenance::429', ['refresh.seconds' => 60, 'refresh.codes' => [503, 429]]);
        $this->assertStringContainsString('<meta http-equiv="refresh" content="60">', $html);
    }

    #[Test]
    public function auto_refresh_can_be_disabled(): void
    {
        $html = $this->renderPage('maintenance::503', ['refresh.seconds' => 0]);

        $this->assertStringNotContainsString('http-equiv="refresh"', $html);
        $this->assertStringNotContainsString('checks again automatically', $html);
    }

    #[Test]
    public function page_titles_and_messages_can_be_overridden(): void
    {
        $html = $this->renderPage('maintenance::503', [
            'pages' => [503 => ['title' => 'Upgrading our servers', 'message' => 'New features are on the way.']],
        ]);

        $this->assertStringContainsString('<h1 id="mp-title">Upgrading our servers</h1>', $html);
        $this->assertStringContainsString('New features are on the way.', $html);
        $this->assertStringContainsString('<title>Upgrading our servers (503) | Acme Store</title>', $html);
    }

    #[Test]
    public function translations_can_be_overridden(): void
    {
        $this->app['translator']->addLines(['messages.404.title' => 'Yeh page nahi mila'], 'en', 'maintenance');

        $html = $this->renderPage('maintenance::404');

        $this->assertStringContainsString('<h1 id="mp-title">Yeh page nahi mila</h1>', $html);
    }
}
