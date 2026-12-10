<?php

namespace App\Providers;

use App\Http\Controllers\Api\ConvertController;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Events\LocaleUpdated;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Number;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Number::useLocale($this->app->getLocale());

        Event::listen(function (LocaleUpdated $event): void {
            Number::useLocale($event->locale);
        });

        RateLimiter::for('api-convert', function (Request $request): Limit {
            return Limit::perMinute(ConvertController::MAX_ATTEMPTS)
                ->by($request->ip())
                ->response(function (Request $request, array $headers): Response {
                    $message = __('messages.errors.rate_limit', ['max' => ConvertController::MAX_ATTEMPTS]);

                    return response($message, 429, ['Content-Type' => 'text/plain; charset=UTF-8', ...$headers]);
                });
        });
    }
}
