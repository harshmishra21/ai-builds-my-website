<?php

namespace App\Providers;

use App\Contracts\AiProvider;
use App\Models\Business;
use App\Policies\BusinessPolicy;
use App\Services\Ai\GeminiProvider;
use App\Services\Ai\MockAiProvider;
use App\Support\CompatibleArraySessionHandler;
use App\Support\CompatibleDatabaseSessionHandler;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AiProvider::class, function () {
            if (config('ai.mock', false)) {
                return new MockAiProvider();
            }

            return new GeminiProvider();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (! $this->app->environment('testing')) {
            error_reporting(E_ALL & ~E_DEPRECATED);
        }

        Gate::policy(Business::class, BusinessPolicy::class);

        Session::extend('array', function ($app) {
            return new CompatibleArraySessionHandler((int) ($app['config']['session.lifetime'] ?? 120));
        });

        Session::extend('database', function ($app) {
            $connection = $app['db']->connection($app['config']['session.connection']);

            return new CompatibleDatabaseSessionHandler(
                $connection,
                (string) $app['config']['session.table'],
                (int) ($app['config']['session.lifetime'] ?? 120),
                $app
            );
        });

        RateLimiter::for('ai', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('fetch', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });
    }
}
