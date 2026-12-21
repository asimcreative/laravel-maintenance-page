<?php

declare(strict_types=1);

namespace AsimCreative\MaintenancePage\Tests\Feature;

use AsimCreative\MaintenancePage\Tests\TestCase;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Application;
use Illuminate\Routing\Router;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class ErrorPagesTest extends TestCase
{
    /**
     * @param  Router  $router
     */
    protected function defineRoutes($router): void
    {
        $router->get('/abort/{code}', static fn (string $code) => abort((int) $code));
        $router->get('/denied/{code}', static fn (string $code) => abort((int) $code, 'Your <b>plan</b> has expired.'));
        $router->get('/policy', static fn () => throw new AuthorizationException('You do not own this post.'));
        $router->get('/boom', static fn () => throw new \RuntimeException('Kaboom'));
        $router->get('/throttled', static fn () => 'ok')->middleware('throttle:1,1');
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function statuses(): iterable
    {
        yield '404' => [404, 'Page not found'];
        yield '419' => [419, 'Page expired'];
        yield '429' => [429, 'Too many requests'];
        yield '500' => [500, 'Something went wrong'];
        yield '503' => [503, 'We’ll be right back'];
        yield '401 via 4xx' => [401, 'Unauthorized'];
        yield '403 via 4xx' => [403, 'Forbidden'];
        yield '418 via 4xx' => [418, 'I&#039;m a teapot'];
        yield '502 via 5xx' => [502, 'Bad Gateway'];
    }

    #[Test]
    #[DataProvider('statuses')]
    public function laravel_renders_these_pages_for_http_errors(int $code, string $title): void
    {
        $this->get("/abort/{$code}")
            ->assertStatus($code)
            ->assertSee('<main class="mp-card"', false)
            ->assertSee('<h1 id="mp-title">'.$title.'</h1>', false);
    }

    #[Test]
    public function the_419_page_links_back_to_the_referring_page(): void
    {
        $this->get('/abort/419', ['Referer' => 'http://localhost/checkout'])
            ->assertStatus(419)
            ->assertSee('<a class="mp-button mp-button-secondary" href="http://localhost/checkout">Go back</a>', false);
    }

    #[Test]
    public function the_419_page_has_no_go_back_button_without_a_referring_page(): void
    {
        // Without a Referer, url()->previous() falls back to the site root,
        // which the "Back to homepage" button already links to.
        $this->get('/abort/419')
            ->assertStatus(419)
            ->assertSee('Back to homepage')
            ->assertDontSee('>Go back</a>', false);
    }

    #[Test]
    public function unknown_routes_use_the_404_page(): void
    {
        $this->get('/does-not-exist')
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('Acme Store');
    }

    #[Test]
    public function uncaught_exceptions_use_the_500_page_without_leaking_details(): void
    {
        $this->get('/boom')
            ->assertStatus(500)
            ->assertSee('Something went wrong')
            ->assertDontSee('Kaboom');
    }

    #[Test]
    public function the_403_page_shows_why_access_was_denied_like_laravels_own_page(): void
    {
        $this->get('/denied/403')
            ->assertForbidden()
            ->assertSee('<p class="mp-message">Your &lt;b&gt;plan&lt;/b&gt; has expired.</p>', false);

        $this->get('/policy')->assertForbidden()->assertSee('You do not own this post.');

        // Without a message the default text stays.
        $this->get('/abort/403')->assertForbidden()->assertSee('The request could not be completed.');
    }

    #[Test]
    public function other_pages_do_not_print_the_exception_message(): void
    {
        foreach ([404, 409, 500, 503] as $code) {
            $this->get("/denied/{$code}")->assertStatus($code)->assertDontSee('has expired');
        }
    }

    #[Test]
    public function configured_text_wins_over_the_403_reason(): void
    {
        $this->app['config']->set('maintenance-page.pages', [403 => ['message' => 'Ask your manager for access.']]);

        $this->get('/denied/403')->assertSee('Ask your manager for access.')->assertDontSee('has expired');
    }

    #[Test]
    public function rate_limited_requests_show_when_to_retry(): void
    {
        $this->get('/throttled')->assertOk();

        $this->get('/throttled')
            ->assertStatus(429)
            ->assertHeader('Retry-After', '60')
            ->assertSee('Please try again in 1 minute.');
    }

    #[Test]
    public function json_requests_are_left_to_laravel(): void
    {
        $this->getJson('/abort/404')
            ->assertNotFound()
            ->assertJsonStructure(['message'])
            ->assertDontSee('mp-card');
    }

    #[Test]
    public function the_applications_own_error_views_take_precedence(): void
    {
        $this->app['config']->set('view.paths', [
            __DIR__.'/../Fixtures/views',
            ...$this->app['config']->get('view.paths'),
        ]);

        $this->get('/abort/404')->assertNotFound()->assertSee('Custom app 404')->assertDontSee('mp-card');
        $this->get('/abort/500')->assertStatus(500)->assertSee('mp-card', false);
    }

    #[Test]
    #[DefineEnvironment('disableErrorPages')]
    public function registration_as_error_pages_can_be_turned_off(): void
    {
        $this->get('/abort/404')->assertNotFound()->assertDontSee('mp-card');

        $this->assertStringContainsString('mp-card', view('maintenance::404')->render());
    }

    /**
     * @param  Application  $app
     */
    protected function disableErrorPages($app): void
    {
        $app['config']->set('maintenance-page.register_error_pages', false);
    }
}
