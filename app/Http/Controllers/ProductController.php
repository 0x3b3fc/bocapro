<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\UserInteraction;
use App\Services\AiRecommendationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private AiRecommendationService $aiRecommendationService
    ) {}

    /**
     * Display a listing of products.
     */
    public function index(Request $request): View
    {
        $query = Product::query()
            ->where('is_active', true)
            ->where('stock', '>', 0);

        // Filter by category
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        // Search functionality
        if ($request->filled('search')) {
            $searchTerm = $request->string('search')->toString();
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('description', 'LIKE', "%{$searchTerm}%");
            });
        }

        // Sorting
        $sort = $request->get('sort', 'latest');
        switch ($sort) {
            case 'price_low':
                $query->orderBy('price', 'asc');
                break;
            case 'price_high':
                $query->orderBy('price', 'desc');
                break;
            case 'name':
                $query->orderBy('name', 'asc');
                break;
            default:
                $query->latest();
                break;
        }

        $products = $query->paginate(12);

        // Get available categories
        $categories = Product::query()
            ->where('is_active', true)
            ->select('category')
            ->distinct()
            ->whereNotNull('category')
            ->pluck('category')
            ->sort();

        return view('products.index', compact('products', 'categories'));
    }

    /**
     * Display the specified product.
     */
    public function show(Product $product): View
    {
        abort_if(! $product->is_active, 404);

        // Log user interaction
        UserInteraction::log(
            auth()->user(),
            Session::getId(),
            $product,
            'view'
        );

        // Get AI recommendations based on current product
        $recommendedProducts = $this->aiRecommendationService
            ->getRecommendations(
                auth()->user(),
                'product_page',
                $product,
                4
            );

        // Get related products (same category)
        $relatedProducts = Product::query()
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->where('category', $product->category)
            ->where('id', '!=', $product->id)
            ->limit(4)
            ->get();

        return view('products.show', compact('product', 'recommendedProducts', 'relatedProducts'));
    }
}
