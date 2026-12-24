<?php

namespace App\Providers;

use App\Models\Answer;
use App\Models\AssignmentSubmissionFile;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\User;
use App\Policies\SubmissionFilePolicy;
use App\Services\AI\AIGatewayService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AIGatewayService::class, function () {
            $primary = Setting::get('ai.primary_model', config('ai.defaults.primary_model'));
            $fallback = Setting::get('ai.fallback_model', config('ai.defaults.fallback_model'));
            $provider = config("ai.models.$primary.provider", 'openai');

            return new AIGatewayService(
                http: app(Factory::class),
                provider: $provider,
                primaryModel: $primary,
                fallbackModel: $fallback,
                timeout: (int) Setting::get('ai.timeout_ms', config('ai.defaults.timeout_ms')),
                maxRetries: (int) Setting::get('ai.max_retries', config('ai.defaults.max_retries')),
                temperature: (float) Setting::get('ai.temperature', config('ai.defaults.temperature')),
                tokenLimit: (int) Setting::get('ai.token_limit', config('ai.defaults.token_limit')),
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(AssignmentSubmissionFile::class, SubmissionFilePolicy::class);
        Gate::define('admin', fn (User $user): bool => $user->hasRole('admin'));

        Route::model('submission', Submission::class);
        Route::model('answer', Answer::class);

        RateLimiter::for('ai-generate', function (Request $request) {
            return Limit::perMinute(5)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('ai-grade', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });

        foreach (['uploads' => 10, 'imports' => 10, 'exports' => 5, 'extract' => 5] as $name => $attempts) {
            RateLimiter::for($name, function (Request $request) use ($attempts) {
                return Limit::perMinute($attempts)->by($request->user()?->id ?: $request->ip());
            });
        }
    }
}
