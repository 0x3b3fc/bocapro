<?php

namespace App\Providers;

use App\Services\AI\GeminiClient;
use App\Services\AI\ProductRecommendationEngine;
use App\Services\AiRecommendationService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register AI services
        $this->app->singleton(GeminiClient::class);

        $this->app->singleton(ProductRecommendationEngine::class, function ($app) {
            return new ProductRecommendationEngine($app->make(GeminiClient::class));
        });

        $this->app->singleton(AiRecommendationService::class, function ($app) {
            return new AiRecommendationService($app->make(ProductRecommendationEngine::class));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
