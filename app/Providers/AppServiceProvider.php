<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\PaymentGatewayInterface;
use App\Services\Llm\Adapters\FakeLlmAdapter;
use App\Services\Payment\GatewayManager;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGatewayInterface::class, function ($app) {
            return $app->make(GatewayManager::class)->default();
        });

        $this->app->singleton(FakeLlmAdapter::class);
    }

    public function boot(): void
    {
        $this->configureModels();
        $this->configureRateLimiting();
    }

    private function configureModels(): void
    {
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        });

        RateLimiter::for('geocoding', function (Request $request) {
            return Limit::perMinute(30)->by('geocoding:'.$request->ip());
        });

        // 5 percobaan per 15 menit per akun dan per IP (FR-A07, NFR-09).
        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower((string) $request->input('email'));

            return [
                Limit::perMinutes(15, 5)->by('login-account:'.sha1($email.'|'.$request->ip())),
                Limit::perMinutes(15, 5)->by('login-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perHour(5)->by('register:'.$request->ip());
        });

        RateLimiter::for('otp', function (Request $request) {
            $identifier = Str::lower((string) ($request->input('email') ?? $request->input('identifier')));

            return [
                Limit::perMinutes(15, 5)->by('otp:'.sha1($identifier.'|'.$request->ip())),
                Limit::perMinutes(15, 10)->by('otp-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('password-reset', function (Request $request) {
            return Limit::perMinutes(15, 3)->by('pwreset:'.$request->ip());
        });

        RateLimiter::for('ai-chat', function (Request $request) {
            return Limit::perMinute(10)->by('ai:'.($request->user()?->getAuthIdentifier() ?: $request->ip()));
        });

        RateLimiter::for('upload', function (Request $request) {
            return Limit::perMinute(20)->by('upload:'.($request->user()?->getAuthIdentifier() ?: $request->ip()));
        });

        RateLimiter::for('webhook', function (Request $request) {
            return Limit::perMinute(120)->by('webhook:'.$request->ip());
        });

        RateLimiter::for('review', function (Request $request) {
            return Limit::perMinute(5)->by('review:'.($request->user()?->getAuthIdentifier() ?: $request->ip()));
        });
    }
}
