<?php

namespace App\Http\Controllers\Admin;

use App\Models\Brand;
use App\Models\Product;
use App\Models\Collection;
use Illuminate\Support\Str;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class AdminProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $products = Product::with('brand', 'collection', 'product_images')->get();
        $brands = Brand::all();
        $collections = Collection::all();
        return inertia('Admin/Products/Index', [
            'products' => $products,
            'brands' => $brands,
            'collections' => $collections,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $brands = Brand::all();
        $collections = Collection::all();
        return inertia('Admin/Products/Create', [
            'brands' => $brands,
            'collections' => $collections
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate(['collection_id' => 'required|exists:collections,id']);

        //dd($request->all());
        //dd($request->file('product_images'));
        $product = new Product();
        $product->title = $request->title;
        $product->slug = $request->slug ?? Str::slug($request->title);
        $product->description = $request->description;
        $product->price = $request->price;
        $product->quantity = $request->quantity;
        $product->brand_id = $request->brand_id;
        $product->collection_id = $request->collection_id;
        $product->is_published = $request->is_published ? 1 : 0;
        $product->instock = $request->instock ? 1 : 0;
        $product->save();

        //check if the product has an image uploaded
        if ($request->hasFile('product_images')) {
            $productImages = $request->file('product_images');
            foreach ($productImages as $image) {
                // Generate a unique name for the image using timestamp and random string
                $uniqueName = time() . '-' . Str::random(10) . '.' . $image->getClientOriginalExtension();
                // Store the image in the public folder with the unique name
                $image->move('product_images', $uniqueName);
                // Create a new product image record with the product_id and unique name
                ProductImage::create([
                    'product_id' => $product->id,
                    'image' => 'product_images/' . $uniqueName,
                ]);
            }
        }

        return redirect()->route('admin.products.index')->with('success', 'Product created successfully');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $product = Product::with('brand', 'collection', 'product_images')->findOrFail($id);
        return inertia('Admin/Products/Show', [
            'product' => $product
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $product = Product::with('brand', 'collection', 'product_images')->findOrFail($id);
        $brands = Brand::all();
        $collections = Collection::all();
        return inertia('Admin/Products/Edit', [
            'product' => $product,
            'brands' => $brands,
            'collections' => $collections
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate(['collection_id' => 'required|exists:collections,id']);

        //dd($request->all());
        $product = Product::find($id);
        $product->title = $request->title;
        // Keep the slug if none is sent: the home hero finds the pyjama set by it
        $product->slug = $request->filled('slug') ? $request->slug : $product->slug;
        $product->description = $request->description;
        $product->price = $request->price;
        $product->quantity = $request->quantity;
        $product->brand_id = $request->brand_id ?: null;
        $product->collection_id = $request->collection_id;
        $product->is_published = $request->is_published ? 1 : 0;
        $product->instock = $request->instock ? 1 : 0;

        //check if the product has an image uploaded
        if ($request->hasFile('product_images')) {
            $productImages = $request->file('product_images');
            // Loop through each uploaded image
            foreach ($productImages as $image) {
                // Generate a unique name for the image using timestamp and random string
                $uniqueName = time() . '-' . Str::random(10) . '.' . $image->getClientOriginalExtension();

                // Store the image in the public folder with the unique name
                $image->move('product_images', $uniqueName);

                // Create a new product image record with the product_id and unique name
                ProductImage::create([
                    'product_id' => $product->id,
                    'image' => 'product_images/' . $uniqueName,
                ]);
            }
        }

        $product->update();

        return redirect()->route('admin.products.index')->with('success', 'Product updated successfully');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy( $id)
    {
        $product = Product::find($id);
        $product->delete();
        return redirect()->route('admin.products.index')->with('success', 'Product deleted successfully');
    }

    public function deleteimage($id)
    {
        $image = ProductImage::where('id', $id)->delete();
        return redirect()->route('admin.products.index')->with('success', 'Product image deleted successfully');
    }
}
