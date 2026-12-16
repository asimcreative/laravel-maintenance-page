<?php

declare(strict_types=1);

namespace AsimCreative\MaintenancePage\Tests\Feature;

use AsimCreative\MaintenancePage\Tests\TestCase;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\Test;

final class MaintenanceModeTest extends TestCase
{
    protected function defineRoutes($router): void
    {
        $router->get('/', static fn () => 'Home page');
    }

    protected function tearDown(): void
    {
        if ($this->app !== null && $this->app->maintenanceMode()->active()) {
            $this->artisan('up');
        }

        parent::tearDown();
    }

    #[Test]
    public function down_with_render_prerenders_the_maintenance_view(): void
    {
        $this->artisan('down', ['--render' => 'maintenance::503'])->assertSuccessful();

        $template = $this->app->maintenanceMode()->data()['template'] ?? null;

        $this->assertIsString($template);
        $this->assertStringContainsString('<main class="mp-card"', $template);
        $this->assertStringContainsString('We’ll be right back', $template);
        $this->assertStringContainsString('Acme Store', $template);
    }

    #[Test]
    public function requests_receive_the_prerendered_page_with_a_503(): void
    {
        $this->artisan('down', ['--render' => 'maintenance::503', '--retry' => 120, '--refresh' => 15])->assertSuccessful();

        $this->get('/')
            ->assertStatus(503)
            ->assertHeader('Retry-After', '120')
            ->assertHeader('Refresh', '15')
            ->assertSee('We’ll be right back')
            ->assertSee('Please try again in 2 minutes.')
            ->assertDontSee('Home page');
    }

    #[Test]
    public function a_retry_date_becomes_the_estimated_return_time(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-16 10:00:00', 'UTC'));

        $this->artisan('down', ['--render' => 'maintenance::503', '--retry' => '2026-12-16 12:00:00'])->assertSuccessful();

        $this->get('/')
            ->assertStatus(503)
            ->assertSee('datetime="2026-12-16T12:00:00+00:00"', false)
            ->assertSee('Expected back by');
    }

    #[Test]
    public function config_is_baked_in_when_the_page_is_prerendered(): void
    {
        $this->app['config']->set('maintenance-page.estimated_return', 'after the database upgrade');
        $this->app['config']->set('maintenance-page.contact.url', 'https://status.example.com');

        $this->artisan('down', ['--render' => 'maintenance::503'])->assertSuccessful();

        $this->app['config']->set('maintenance-page.estimated_return', null);

        $this->get('/')
            ->assertStatus(503)
            ->assertSee('Expected back: after the database upgrade')
            ->assertSee('href="https://status.example.com"', false);
    }

    #[Test]
    public function the_errors_namespace_also_resolves_to_this_page(): void
    {
        $this->artisan('down', ['--render' => 'errors::503'])->assertSuccessful();

        $this->get('/')->assertStatus(503)->assertSee('<main class="mp-card"', false);
    }

    #[Test]
    public function down_without_render_still_uses_this_page_through_the_error_handler(): void
    {
        $this->artisan('down', ['--retry' => 60])->assertSuccessful();

        $this->get('/')
            ->assertStatus(503)
            ->assertHeader('Retry-After', '60')
            ->assertSee('<main class="mp-card"', false)
            ->assertSee('Please try again in 1 minute.');
    }

    #[Test]
    public function the_site_is_back_after_up(): void
    {
        $this->artisan('down', ['--render' => 'maintenance::503'])->assertSuccessful();
        $this->get('/')->assertStatus(503);

        $this->artisan('up')->assertSuccessful();

        $this->get('/')->assertOk()->assertSee('Home page');
    }
}
