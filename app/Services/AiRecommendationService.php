<?php

namespace App\Services;

use App\Models\AiRecommendation;
use App\Models\Product;
use App\Models\User;
use App\Services\AI\ProductRecommendationEngine;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;

class AiRecommendationService
{
    private ProductRecommendationEngine $aiEngine;

    public function __construct(ProductRecommendationEngine $aiEngine)
    {
        $this->aiEngine = $aiEngine;
    }

    /**
     * Get personalized product recommendations.
     *
     * @return Collection<int, Product>
     */
    public function getRecommendations(
        ?User $user = null,
        string $context = 'homepage',
        ?Product $currentProduct = null,
        int $limit = 6
    ): Collection {
        $sessionId = Session::getId();

        // Check for cached recommendations
        $cached = AiRecommendation::getCached($user, $sessionId, $context);
        if ($cached) {
            return $this->getProductsFromRecommendations($cached->recommendations_json, $limit);
        }

        // Generate new recommendations using AI engine
        $recommendations = $this->aiEngine->generateRecommendations(
            $user,
            $sessionId,
            $context,
            $currentProduct,
            $limit
        );

        if (! empty($recommendations)) {
            // Extract product IDs for caching
            $productIds = array_column($recommendations, 'product_id');

            // Store in cache with metadata
            AiRecommendation::store(
                $user,
                $sessionId,
                $context,
                $productIds,
                [
                    'ai_generated' => true,
                    'recommendations_with_scores' => $recommendations,
                    'engine_version' => '2.0',
                    'context' => $context,
                ],
                60 // Cache for 60 minutes
            );

            // Return products with proper typing
            return collect($recommendations)
                ->pluck('product')
                ->filter(fn ($item) => $item instanceof Product)
                ->values();
        }

        // Fallback to rule-based recommendations
        $fallbackIds = $this->getFallbackRecommendations($limit);

        return $this->getProductsFromRecommendations($fallbackIds, $limit);
    }

    /**
     * Get detailed recommendations with scores and reasons.
     *
     * @return array<int, array{product_id: int, product: Product, score: float, reason: string}>
     */
    public function getDetailedRecommendations(
        ?User $user = null,
        string $context = 'homepage',
        ?Product $currentProduct = null,
        int $limit = 6
    ): array {
        $sessionId = Session::getId();

        // Generate recommendations using AI engine
        $recommendations = $this->aiEngine->generateRecommendations(
            $user,
            $sessionId,
            $context,
            $currentProduct,
            $limit
        );

        if (! empty($recommendations)) {
            return $recommendations;
        }

        // Fallback to basic recommendations
        $fallbackIds = $this->getFallbackRecommendations($limit);
        $products = $this->getProductsFromRecommendations($fallbackIds, $limit);

        return $products->map(function ($product) {
            return [
                'product_id' => (int) $product->id,
                'product' => $product,
                'score' => 0.5,
                'reason' => 'Featured or popular product',
            ];
        })->values()->all();
    }

    /**
     * Get fallback recommendations when AI fails.
     *
     * @return array<int, int>
     */
    private function getFallbackRecommendations(int $limit): array
    {
        // Return featured products first, then popular ones
        $featured = Product::query()
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->where('is_featured', true)
            ->limit($limit)
            ->pluck('id')
            ->map(fn ($id) => is_numeric($id) ? (int) $id : 0)
            ->filter()
            ->toArray();

        if (count($featured) < $limit) {
            $additional = Product::query()
                ->where('is_active', true)
                ->where('stock', '>', 0)
                ->whereNotIn('id', $featured)
                ->inRandomOrder()
                ->limit($limit - count($featured))
                ->pluck('id')
                ->map(fn ($id) => is_numeric($id) ? (int) $id : 0)
                ->filter()
                ->toArray();

            $featured = array_merge($featured, $additional);
        }

        return array_values(array_map(fn ($id) => is_numeric($id) ? (int) $id : 0, $featured));
    }

    /**
     * Get products from recommendation IDs.
     *
     * @param  array<int, int>  $productIds
     * @return Collection<int, Product>
     */
    private function getProductsFromRecommendations(array $productIds, int $limit): Collection
    {
        if (empty($productIds)) {
            $productIds = $this->getFallbackRecommendations($limit);
        }

        $products = Product::query()
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->whereIn('id', array_slice($productIds, 0, $limit))
            ->get();

        // Maintain the order from recommendations
        $orderedProducts = collect();
        foreach ($productIds as $id) {
            $product = $products->firstWhere('id', $id);
            if ($product) {
                $orderedProducts->push($product);
            }
        }

        // Fill remaining spots with fallback if needed
        if ($orderedProducts->count() < $limit) {
            $fallbackIds = $this->getFallbackRecommendations($limit - $orderedProducts->count());
            $fallbackProducts = Product::query()
                ->where('is_active', true)
                ->where('stock', '>', 0)
                ->whereIn('id', $fallbackIds)
                ->whereNotIn('id', $orderedProducts->pluck('id'))
                ->get();

            $orderedProducts = $orderedProducts->concat($fallbackProducts);
        }

        return $orderedProducts->take($limit);
    }

    /**
     * Clear cached recommendations for a user/session.
     */
    public function clearCache(?User $user = null, ?string $sessionId = null): void
    {
        $sessionId = $sessionId ?? Session::getId();

        $query = AiRecommendation::query();

        if ($user) {
            $query->where('user_id', $user->id);
        } else {
            $query->where('session_id', $sessionId);
        }

        $query->delete();
    }

    /**
     * Get recommendation analytics.
     *
     * @return array{total_recommendations: int, contexts_used: int, last_generated: string|null, cache_hit_rate: float}
     */
    public function getAnalytics(?User $user = null): array
    {
        $sessionId = Session::getId();

        $query = AiRecommendation::query();

        if ($user) {
            $query->where('user_id', $user->id);
        } else {
            $query->where('session_id', $sessionId);
        }

        $recommendations = $query->get();

        $lastGenerated = $recommendations->max('created_at');

        return [
            'total_recommendations' => $recommendations->count(),
            'contexts_used' => $recommendations->pluck('context')->unique()->count(),
            'last_generated' => $lastGenerated instanceof \Carbon\Carbon ? $lastGenerated->toISOString() : null,
            'cache_hit_rate' => (float) ($recommendations->where('created_at', '>', now()->subHour())->count() / max(1, $recommendations->count())),
        ];
    }
}
