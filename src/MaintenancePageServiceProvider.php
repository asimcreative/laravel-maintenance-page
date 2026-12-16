<?php

declare(strict_types=1);

namespace AsimCreative\MaintenancePage;

use AsimCreative\MaintenancePage\View\PageComposer;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Support\ServiceProvider;

final class MaintenancePageServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/maintenance-page.php', 'maintenance-page');

        $this->app->singleton(PageFactory::class, static fn (Application $app): PageFactory => new PageFactory(
            $app,
            $app->make('config'),
            $app->make('translator'),
        ));
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views/pages', 'maintenance');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'maintenance');

        $this->callAfterResolving('view', static function (ViewFactory $views): void {
            $views->composer('maintenance::*', PageComposer::class);
        });

        if ($this->app->make('config')->get('maintenance-page.register_error_pages', true)) {
            $this->registerErrorPages();
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/maintenance-page.php' => $this->app->configPath('maintenance-page.php'),
            ], 'maintenance-page-config');

            $this->publishes([
                __DIR__.'/../resources/views/pages' => $this->app->resourcePath('views/vendor/maintenance'),
            ], 'maintenance-page-views');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/maintenance'),
            ], 'maintenance-page-lang');
        }
    }

    /**
     * Laravel looks up error pages as errors::{code}, built from every entry
     * in view.paths plus its own fallback directory. Appending a directory
     * that only contains errors/*.blade.php puts these pages after the
     * application's own resources/views/errors and before the framework's.
     */
    private function registerErrorPages(): void
    {
        $config = $this->app->make('config');
        $path = realpath(__DIR__.'/../resources/error-views') ?: __DIR__.'/../resources/error-views';
        $paths = (array) $config->get('view.paths', []);

        if (! in_array($path, $paths, true)) {
            $config->set('view.paths', [...$paths, $path]);
        }
    }
}
