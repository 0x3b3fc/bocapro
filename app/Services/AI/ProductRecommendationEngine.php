<?php

namespace App\Services\AI;

use App\Models\Product;
use App\Models\User;
use App\Models\UserInteraction;
use App\Services\AI\Schemas\ProductRecommendationSchema;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class ProductRecommendationEngine
{
    private GeminiClient $geminiClient;

    public function __construct(GeminiClient $geminiClient)
    {
        $this->geminiClient = $geminiClient;
    }

    /**
     * Generate personalized product recommendations.
     */
    public function generateRecommendations(
        ?User $user,
        string $sessionId,
        string $context,
        ?Product $currentProduct = null,
        int $limit = 6
    ): array {
        try {
            $userData = $this->prepareUserData($user, $sessionId, $currentProduct);
            $availableProducts = $this->getAvailableProducts();

            $prompt = $this->buildPrompt($userData, $availableProducts, $context, $limit);

            $response = $this->geminiClient->generateStructuredResponse(
                $prompt,
                ProductRecommendationSchema::getSchema(),
                [
                    'temperature' => 0.7,
                    'maxOutputTokens' => 2048,
                    'timeout' => 15,
                ]
            );

            if ($response && isset($response['recommendations'])) {
                return $this->processRecommendations($response['recommendations'], $limit);
            }

        } catch (\Exception $e) {
            Log::error('AI recommendation generation failed: '.$e->getMessage());
        }

        return [];
    }

    /**
     * Prepare user data for AI analysis.
     */
    private function prepareUserData(?User $user, string $sessionId, ?Product $currentProduct): array
    {
        $data = [
            'user_type' => $user ? 'registered' : 'guest',
            'current_product' => null,
            'interactions' => [],
            'purchase_history' => [],
            'preferences' => [],
        ];

        if ($currentProduct) {
            $data['current_product'] = [
                'id' => $currentProduct->id,
                'name' => $currentProduct->name,
                'category' => $currentProduct->category,
                'price' => $currentProduct->price,
                'is_featured' => $currentProduct->is_featured,
            ];
        }

        // Get recent interactions
        $userId = $user?->id;
        $interactions = UserInteraction::query()
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
            ->when($userId === null, fn ($q) => $q->where('session_id', $sessionId))
            ->with('product')
            ->latest()
            ->limit(20)
            ->get();

        $data['interactions'] = $interactions->map(function ($interaction) {
            if (! $interaction->product) {
                return null;
            }

            return [
                'type' => $interaction->interaction_type,
                'product' => [
                    'id' => $interaction->product->id,
                    'name' => $interaction->product->name,
                    'category' => $interaction->product->category,
                    'price' => $interaction->product->price,
                ],
                'timestamp' => $interaction->created_at?->toISOString(),
            ];
        })->filter()->values()->toArray();

        // Get purchase history for registered users
        if ($user) {
            $purchases = $user->orders()
                ->with('items.product')
                ->where('payment_status', 'paid')
                ->latest()
                ->limit(10)
                ->get()
                ->flatMap(fn ($order) => $order->items)
                ->map(function ($item) {
                    return [
                        'product' => [
                            'id' => $item->product_id,
                            'name' => $item->product_name,
                            'category' => $item->product->category ?? 'unknown',
                            'price' => $item->product_price,
                        ],
                        'quantity' => $item->quantity,
                        'total_spent' => $item->total,
                    ];
                })->toArray();

            $data['purchase_history'] = $purchases;

            // Analyze preferences
            $data['preferences'] = $this->analyzeUserPreferences($interactions, $purchases);
        }

        return $data;
    }

    /**
     * Analyze user preferences from interaction and purchase data.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\UserInteraction>  $interactions
     */
    private function analyzeUserPreferences(Collection $interactions, array $purchases): array
    {
        $categories = collect($interactions->pluck('product.category'))
            ->merge(collect($purchases)->pluck('product.category'))
            ->filter()
            ->countBy()
            ->sortDesc();

        $priceRanges = collect($purchases)
            ->pluck('product.price')
            ->filter()
            ->map(function ($price) {
                if ($price < 25) {
                    return 'budget';
                }
                if ($price < 100) {
                    return 'mid-range';
                }
                if ($price < 300) {
                    return 'premium';
                }

                return 'luxury';
            })
            ->countBy()
            ->sortDesc();

        return [
            'preferred_categories' => $categories->take(5)->keys()->toArray(),
            'price_preference' => $priceRanges->keys()->first() ?? 'mid-range',
            'avg_order_value' => collect($purchases)->avg('total_spent') ?? 0,
            'interaction_frequency' => $interactions->count(),
        ];
    }

    /**
     * Get available products for recommendation.
     */
    private function getAvailableProducts(): array
    {
        return Product::query()
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->select('id', 'name', 'category', 'price', 'is_featured', 'stock')
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'category' => $product->category,
                    'price' => $product->price,
                    'is_featured' => $product->is_featured,
                    'stock_level' => $this->getStockLevel($product->stock),
                ];
            })
            ->toArray();
    }

    /**
     * Get stock level category.
     */
    private function getStockLevel(int $stock): string
    {
        if ($stock > 50) {
            return 'high';
        }
        if ($stock > 10) {
            return 'medium';
        }
        if ($stock > 0) {
            return 'low';
        }

        return 'out_of_stock';
    }

    /**
     * Build AI prompt with structured data.
     */
    private function buildPrompt(array $userData, array $availableProducts, string $context, int $limit): string
    {
        $basePrompt = ProductRecommendationSchema::getPromptTemplate();

        $contextualPrompt = "\n\nCONTEXT: {$context}\n";
        $contextualPrompt .= "REQUESTED RECOMMENDATIONS: {$limit}\n\n";

        $userDataPrompt = "USER DATA:\n".json_encode($userData, JSON_PRETTY_PRINT)."\n\n";

        $productDataPrompt = "AVAILABLE PRODUCTS:\n";
        // Limit products in prompt to avoid token limits
        $limitedProducts = array_slice($availableProducts, 0, 100);
        $productDataPrompt .= json_encode($limitedProducts, JSON_PRETTY_PRINT)."\n\n";

        $instructionsPrompt = "INSTRUCTIONS:
1. Analyze the user's behavior patterns and preferences
2. Consider the current context (homepage, product page, etc.)
3. Recommend {$limit} products that best match the user's interests
4. Provide confidence scores (0-1) for each recommendation
5. Include clear reasoning for each recommendation
6. Prioritize products that are in stock and relevant
7. Consider price preferences and category interests
8. Return the response as valid JSON matching the provided schema\n\n";

        return $basePrompt.$contextualPrompt.$userDataPrompt.$productDataPrompt.$instructionsPrompt;
    }

    /**
     * Process and validate AI recommendations.
     */
    private function processRecommendations(array $recommendations, int $limit): array
    {
        $processed = [];

        foreach ($recommendations as $rec) {
            if (! isset($rec['product_id']) || ! is_numeric($rec['product_id'])) {
                continue;
            }

            // Validate that the product exists and is available
            $product = Product::find($rec['product_id']);
            if (! $product || ! $product->is_active || $product->stock <= 0) {
                continue;
            }

            $processed[] = [
                'product_id' => (int) $rec['product_id'],
                'score' => $rec['score'] ?? 0.5,
                'reason' => $rec['reason'] ?? 'AI recommended',
                'product' => $product,
            ];

            if (count($processed) >= $limit) {
                break;
            }
        }

        // Sort by score (highest first)
        usort($processed, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_slice($processed, 0, $limit);
    }
}
