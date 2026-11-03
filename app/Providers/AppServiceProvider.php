<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AI\AiClient;
use App\Services\AI\AiGateway;
use App\Services\AI\Drivers\FakeAiClient;
use App\Services\BrandingSettings;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(BrandingSettings::class);
        $this->app->scoped(AiClient::class, AiGateway::class);
        $this->app->singleton(FakeAiClient::class, fn (): FakeAiClient => new FakeAiClient(config('ai.model') ?: 'fake-model'));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureRateLimits();

        JsonResource::withoutWrapping();
    }

    /**
     * Define gates for admin-only areas of the application.
     */
    /**
     * Demo limits only apply when DEMO_MODE is on; otherwise they are unlimited.
     */
    protected function configureRateLimits(): void
    {
        RateLimiter::for('webhook-inbox', fn (Request $request): Limit => Limit::perMinute(60)->by((string) $request->route('token')));

        RateLimiter::for('demo-actions', fn (Request $request): array|Limit => config('demo.enabled') ? [
            Limit::perHour((int) config('demo.rate_limits.actions_per_hour_per_user'))->by('user:'.$request->user()?->id),
            Limit::perHour((int) config('demo.rate_limits.actions_per_hour_per_ip'))->by('ip:'.$request->ip()),
        ] : Limit::none());

        RateLimiter::for('demo-accounts', fn (Request $request): Limit => config('demo.enabled')
            ? Limit::perHour((int) config('demo.rate_limits.demo_accounts_per_hour_per_ip'))->by($request->ip())
            : Limit::none());

        RateLimiter::for('demo-requests', fn (Request $request): Limit => config('demo.enabled')
            ? Limit::perMinute((int) config('demo.rate_limits.requests_per_minute_per_ip'))->by($request->ip())
            : Limit::none());
    }

    protected function configureAuthorization(): void
    {
        Gate::define('manage-branding', fn (User $user): bool => $user->isAdmin());
        Gate::define('view-ai-usage', fn (User $user): bool => $user->isAdmin());
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
