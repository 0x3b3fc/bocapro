<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\AiRecommendationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private AiRecommendationService $aiRecommendationService
    ) {}

    /**
     * Show the application homepage.
     */
    public function index(Request $request): View
    {
        // Get featured products
        $featuredProducts = Product::query()
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->featured()
            ->latest()
            ->limit(8)
            ->get();

        // Get AI recommendations for logged-in users
        $recommendedProducts = collect();
        if (auth()->check()) {
            $recommendedProducts = $this->aiRecommendationService
                ->getRecommendations(auth()->user(), 'homepage', null, 6);
        } else {
            // For guests, show popular products
            $recommendedProducts = Product::query()
                ->where('is_active', true)
                ->where('stock', '>', 0)
                ->inRandomOrder()
                ->limit(6)
                ->get();
        }

        // Get latest products
        $latestProducts = Product::query()
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->latest()
            ->limit(12)
            ->get();

        return view('home', compact('featuredProducts', 'recommendedProducts', 'latestProducts'));
    }
}
