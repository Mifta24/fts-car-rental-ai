<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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
        $this->configureRateLimiting();

        Gate::define('write-rental', fn (User $user) => $user->canWriteToRental());
        Gate::define('manage-rental', fn (User $user) => $user->isRentalOwner());
    }

    /**
     * Every customer message costs an LLM round trip, so it is limited per
     * conversation and, as a backstop against rotating tokens, per address.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('agent-start', fn (Request $request) => Limit::perMinute(10)->by('start:'.$request->ip()));

        RateLimiter::for('agent-message', fn (Request $request) => [
            Limit::perMinute(12)->by('conversation:'.($request->input('customer_token') ?: $request->ip())),
            Limit::perMinute(40)->by('ip:'.$request->ip()),
        ]);

        RateLimiter::for('agent-speech', fn (Request $request) => [
            Limit::perMinute(10)->by('speech-conversation:'.($request->input('customer_token') ?: $request->ip())),
            Limit::perMinute(30)->by('speech-ip:'.$request->ip()),
        ]);

        // The page polls this every few seconds while staff are answering, so the
        // allowance is per conversation; the address limit is a roomy backstop for
        // many customers behind one connection (a hotel, an office).
        RateLimiter::for('agent-history', fn (Request $request) => [
            Limit::perMinute(60)->by('history:'.($request->input('customer_token') ?: $request->ip())),
            Limit::perMinute(600)->by('history-ip:'.$request->ip()),
        ]);
    }
}
