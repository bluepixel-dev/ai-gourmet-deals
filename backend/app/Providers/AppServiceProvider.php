<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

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
        RateLimiter::for('ai-search', fn (Request $request) => [
            // ① 1人あたり：1分間に10回まで
            Limit::perMinute(10)
                ->by($request->ip())
                ->response(fn () => response()->json([
                    'message' => '検索回数が多すぎます。1分ほど待ってからお試しください。',
                ], 429)),

            // ② サイト全体：1日あたりの上限（APIの費用を守る）
            Limit::perDay(config('services.anthropic.daily_limit'))
                ->by('ai-search:global')
                ->response(fn () => response()->json([
                    'message' => '本日の検索回数の上限に達しました。明日またお試しください。',
                ], 429)),
        ]);
    }
}
