<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\User;
use App\Services\AI\GeminiClient;
use App\Services\AiRecommendationService;
use Illuminate\Console\Command;

class TestAiRecommendations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ai:test-recommendations {--user=} {--context=homepage} {--limit=5}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test the new Prism-inspired AI recommendation system';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🚀 Testing Prism-Inspired AI Recommendation System');
        $this->info('===============================================');

        // Get user
        $userId = $this->option('user');
        $user = $userId ? User::find($userId) : User::where('is_admin', false)->first();

        if (! $user) {
            $this->error('No user found for testing');

            return 1;
        }

        $context = $this->option('context') ?? 'homepage';
        $limit = (int) $this->option('limit');

        $this->info("User: {$user->name} (ID: {$user->id})");
        $this->info("Context: {$context}");
        $this->info("Limit: {$limit}");
        $this->newLine();

        // Test Gemini Client
        $this->info('🔍 Testing Gemini API Connection...');
        $geminiClient = app(GeminiClient::class);

        $testResponse = $geminiClient->generateContent('Respond with: "AI connection successful"');
        if ($testResponse) {
            $text = $geminiClient->extractText($testResponse);
            $this->info("✅ Gemini API Response: {$text}");
        } else {
            $this->warn('⚠️  Gemini API not responding (using fallback recommendations)');
        }
        $this->newLine();

        // Show user interactions
        $interactions = $user->interactions()->with('product')->latest()->limit(10)->get();
        $this->info("📊 User Interaction History ({$interactions->count()} recent):");
        foreach ($interactions as $interaction) {
            if ($interaction->product) {
                $this->line("  • {$interaction->interaction_type}: {$interaction->product->name} ({$interaction->product->category})");
            }
        }
        $this->newLine();

        // Test AI Recommendation Service
        $this->info('🤖 Generating AI Recommendations...');
        $service = app(AiRecommendationService::class);

        // Clear cache to force new generation
        $service->clearCache($user);

        // Get detailed recommendations
        $recommendations = $service->getDetailedRecommendations($user, $context, null, $limit);

        $this->info("🎯 Generated {$context} Recommendations:");
        $this->newLine();

        if (empty($recommendations)) {
            $this->warn('No recommendations generated');

            return 1;
        }

        foreach ($recommendations as $index => $rec) {
            $product = $rec['product'];
            $score = number_format($rec['score'], 2);

            $this->info('#{'.($index + 1)."} {$product->name}");
            $this->line("     Category: {$product->category}");
            $this->line("     Price: \${$product->price}");
            $this->line("     Score: {$score}/1.00");
            $this->line("     Reason: {$rec['reason']}");
            $this->line("     Stock: {$product->stock} units");
            $this->newLine();
        }

        // Test caching
        $this->info('🗄️  Testing Recommendation Caching...');
        $start = microtime(true);
        $cachedRecs = $service->getRecommendations($user, $context, null, $limit);
        $cacheTime = (microtime(true) - $start) * 1000;

        $this->info('✅ Cached recommendations retrieved in '.number_format($cacheTime, 2).'ms');
        $this->info('📦 Cached products: '.$cachedRecs->pluck('name')->implode(', '));
        $this->newLine();

        // Analytics
        $analytics = $service->getAnalytics($user);
        $this->info('📈 Recommendation Analytics:');
        $this->line("  Total recommendations: {$analytics['total_recommendations']}");
        $this->line("  Contexts used: {$analytics['contexts_used']}");
        $this->line("  Last generated: {$analytics['last_generated']}");
        $this->line('  Cache hit rate: '.number_format($analytics['cache_hit_rate'] * 100, 1).'%');
        $this->newLine();

        // Test different contexts
        if ($context === 'homepage') {
            $this->info('🔄 Testing Product Page Context...');
            $currentProduct = Product::where('is_active', true)->first();
            if ($currentProduct) {
                $service->clearCache($user);
                $productPageRecs = $service->getDetailedRecommendations(
                    $user,
                    'product_page',
                    $currentProduct,
                    3
                );

                $this->info("🛍️  Related to '{$currentProduct->name}':");
                foreach ($productPageRecs as $index => $rec) {
                    $this->line('  '.($index + 1).". {$rec['product']->name} (Score: ".number_format($rec['score'], 2).')');
                }
            }
        }

        $this->newLine();
        $this->info('✨ AI Recommendation System Test Complete!');

        return 0;
    }
}
