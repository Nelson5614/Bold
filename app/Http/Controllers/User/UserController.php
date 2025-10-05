<?php

namespace App\Http\Controllers\User;

use Inertia\Inertia;
use App\Models\Product;
use App\Models\Category;
use App\Models\Collection;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Application;

class UserController extends Controller
{
    public function index()
    {
        // Get featured products (using best sellers as featured for now)
        $featuredProducts = Product::with(['brand', 'category', 'product_images'])
            ->where('quantity', '>', 0)
            ->orderBy('created_at', 'desc')
            ->take(8)
            ->get();
            
        $categories = Category::all();
        
        $collections = Collection::with(['products' => function($query) {
            $query->with('brand', 'category', 'product_images');
        }])
        ->where('is_active', true)
        ->get();
        
        $bestSellers = $this->getBestSellers();
        
        // About Us Data
        $aboutUs = [
            'stats' => [
                'happy_customers' => $bestSellers->count() * 150,
                'products_sold' => $featuredProducts->count() * 75,
                'collections' => $collections->count(),
                'customer_rating' => 4.8,
            ],
            'core_values' => [
                [
                    'title' => 'Quality',
                    'description' => 'Uncompromising standards in every piece',
                    'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'
                ],
                [
                    'title' => 'Innovation',
                    'description' => 'Modern designs for contemporary living',
                    'icon' => 'M13 10V3L4 14h7v7l9-11h-7z'
                ],
                [
                    'title' => 'Passion',
                    'description' => 'Love for furniture and customer satisfaction',
                    'icon' => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z'
                ],
                [
                    'title' => 'Value',
                    'description' => 'Fair prices for exceptional quality',
                ]
            ]
        ];
        
        return view('welcome', [
            'collections' => $collections,
            'bestSellers' => $bestSellers,
            'products' => $featuredProducts,
            'aboutUs' => $aboutUs,
            'categories' => $categories,
            'canLogin' => \Illuminate\Support\Facades\Route::has('login'),
            'canRegister' => \Illuminate\Support\Facades\Route::has('register'),
            'laravelVersion' => Application::VERSION,
            'phpVersion' => PHP_VERSION,
        ]);
    }

    /**
     * Get best selling products
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    protected function getBestSellers()
    {
        // First get the product IDs with their total sold quantities
        $bestSellerIds = \DB::table('order_items')
            ->select('product_id', \DB::raw('SUM(quantity) as total_sold'))
            ->groupBy('product_id')
            ->having('total_sold', '>', 0)
            ->orderBy('total_sold', 'desc')
            ->take(8)
            ->pluck('product_id');

        // Then fetch the complete product data with relationships
        return Product::with(['brand', 'category', 'product_images'])
            ->whereIn('id', $bestSellerIds)
            ->get()
            ->sortByDesc(function($product) use ($bestSellerIds) {
                return array_search($product->id, $bestSellerIds->toArray());
            });
    }

    public function show($id)
    {
        $product = Product::with('brand', 'category', 'product_images')->findOrFail($id);
        return Inertia::render('User/Show', [
            'product' => $product,
        ]);
    }

    public function category($slug)
    {
        $category = Category::where('slug', $slug)->firstOrFail();
        $products = Product::with('brand', 'category', 'product_images')
            ->where('category_id', $category->id)
            ->orderBy('id', 'asc')
            ->get();
        
        return Inertia::render('User/Category', [
            'category' => $category,
            'products' => $products,
        ]);
    }

    public function collection($slug)
    {
        $collection = Collection::where('slug', $slug)->firstOrFail();
        $products = Product::with('brand', 'category', 'collection', 'product_images')
            ->where('collection_id', $collection->id)
            ->orderBy('id', 'asc')
            ->get();
        
        return Inertia::render('User/Collection', [
            'collection' => $collection,
            'products' => $products,
        ]);
    }

    public function products()
    {
        $products = Product::with('brand', 'category', 'collection', 'product_images')
            ->orderBy('id', 'asc')
            ->paginate(12);
        
        return Inertia::render('User/Products', [
            'products' => $products,
        ]);
    }
}
