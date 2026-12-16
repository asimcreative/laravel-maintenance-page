<?php

declare(strict_types=1);

namespace AsimCreative\MaintenancePage\Tests;

use AsimCreative\MaintenancePage\MaintenancePageServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\View;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @param  Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [MaintenancePageServiceProvider::class];
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.debug', false);
        $app['config']->set('app.name', 'Acme Store');
        $app['config']->set('app.timezone', 'UTC');

        // Testbench ships resources/views/errors/503.blade.php in its skeleton
        // app; a fresh Laravel app has no error views of its own.
        $app['config']->set('view.paths', []);
        $app['config']->set('maintenance-page.brand.name', 'Acme Store');
    }

    /**
     * Render a maintenance::* view with fresh config values applied.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $data
     */
    protected function renderPage(string $view, array $config = [], array $data = []): string
    {
        foreach ($config as $key => $value) {
            $this->app['config']->set("maintenance-page.{$key}", $value);
        }

        return View::make($view, $data)->render();
    }
}
