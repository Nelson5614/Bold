<?php

namespace App\Http\Controllers\User;

use Inertia\Inertia;
use App\Models\Product;
use App\Models\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Http\Controllers\Controller;

class UserController extends Controller
{
    public function index()
    {
        $products = Product::with(['collection', 'product_images'])->withCount('colours')
            ->where('is_published', true)
            ->latest()
            ->get();

        // Satin pyjama sets for the interactive hero, named by their actual colour.
        // bg/word/ink tint the hero stage from the garment's own colour (black and white sets
        // get greys); swatch is the garment colour. Outside the hero the page stays white/grey.
        $looks = collect([
            ['slug' => 'hot-pink', 'name' => 'Hot Pink', 'detail' => null, 'bg' => '#ffd3e6', 'word' => '#ff8fc0', 'ink' => '#3d0a22', 'swatch' => '#ff1f7a'],
            ['slug' => 'black-piped', 'name' => 'Black', 'detail' => 'with white piping', 'bg' => '#e4e4e4', 'word' => '#cbcbcb', 'ink' => '#111111', 'swatch' => '#111111'],
            ['slug' => 'lilac', 'name' => 'Lilac', 'detail' => null, 'bg' => '#ece5f7', 'word' => '#c3aee8', 'ink' => '#2b1d4a', 'swatch' => '#b49be0'],
            ['slug' => 'navy', 'name' => 'Navy', 'detail' => null, 'bg' => '#dde4f1', 'word' => '#a9b9da', 'ink' => '#0f1b3d', 'swatch' => '#1d2a5a'],
            ['slug' => 'blush-pink', 'name' => 'Blush Pink', 'detail' => null, 'bg' => '#f8e8e2', 'word' => '#e9b5aa', 'ink' => '#4a2620', 'swatch' => '#e9b0a6'],
            ['slug' => 'white', 'name' => 'White', 'detail' => null, 'bg' => '#161616', 'word' => '#2e2e2e', 'ink' => '#f5f5f5', 'swatch' => '#f5f5f5'],
            ['slug' => 'black', 'name' => 'Black', 'detail' => null, 'bg' => '#f2f2f2', 'word' => '#dcdcdc', 'ink' => '#111111', 'swatch' => '#111111'],
        ]);

        // The pyjama set is one product with colours; each hero colourway links to it with that colour pre-selected
        $pyjamas = Product::with('colours')->where('slug', 'satin-pyjama-set')->where('is_published', true)->first();
        $looks = $looks->map(function ($look) use ($pyjamas) {
            $colourSlug = Str::slug(trim($look['name'] . ' ' . $look['detail']));
            $hasColour = $pyjamas?->colours->contains(fn ($colour) => Str::slug($colour->name) === $colourSlug);

            return $look + [
                'image' => asset("images/pyjamas/{$look['slug']}.webp"),
                'product_url' => $pyjamas
                    ? route('products.show', $pyjamas->public_id) . ($hasColour ? "?colour={$colourSlug}" : '')
                    : route('products.index'),
                'price' => $pyjamas ? 'M' . number_format($pyjamas->price, 2) : null,
            ];
        });

        // "Shop by collection" tiles. Photos come from the admin (Collections > Edit);
        // a collection without one gets a plain tile rather than a stand-in picture.
        $collections = Collection::where('is_active', true)
            ->withCount('products')
            ->orderBy('id')
            ->get()
            ->map(fn ($collection) => [
                'name' => $collection->name,
                'slug' => $collection->slug,
                'count' => $collection->products_count,
                'image' => $collection->image ? asset($collection->image) : null,
            ]);

        return view('home', [
            'products' => $products,
            'looks' => $looks,
            'collections' => $collections,
        ]);
    }

    public function about()
    {
        return view('about');
    }

    public function show(Product $product)
    {
        $product->load('brand', 'collection', 'product_images', 'colours', 'variants');

        return Inertia::render('User/Show', [
            'product' => $product,
            // ?colour=lilac pre-selects a colour (used by the home page hero)
            'initialColour' => request('colour'),
        ]);
    }

    public function collection($slug)
    {
        $collection = Collection::where('slug', $slug)->firstOrFail();
        $products = Product::with('brand', 'collection', 'product_images')->withCount(['variants', 'colours'])
            ->where('collection_id', $collection->id)
            ->orderBy('id', 'asc')
            ->get();
        
        return Inertia::render('User/Collection', [
            'collection' => $collection,
            'products' => $products,
            'collections' => $this->shopCollections(),
        ]);
    }

    public function products()
    {
        $products = Product::with('brand', 'collection', 'product_images')->withCount(['variants', 'colours'])
            ->orderBy('id', 'asc')
            ->paginate(12);
        
        return Inertia::render('User/Products', [
            'products' => $products,
            'collections' => $this->shopCollections(),
        ]);
    }

    /**
     * Collections for the shop filter chips.
     */
    protected function shopCollections()
    {
        return Collection::where('is_active', true)->orderBy('id')->get(['id', 'name', 'slug']);
    }

}
