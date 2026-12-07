<?php

namespace App\Http\Controllers\Admin;

use App\Models\Collection;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class AdminCollectionController extends Controller
{
    /** Folder under public/ where collection photos are stored (same approach as product_images) */
    private const IMAGE_DIR = 'collection_images';

    public function index()
    {
        $collections = Collection::withCount('products')->orderBy('id', 'asc')->get();
        return inertia('Admin/Collections/Index', [
            'collections' => $collections
        ]);
    }

    public function create()
    {
        return inertia('Admin/Collections/Create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:collections',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        Collection::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
            'image' => $request->hasFile('image') ? $this->storeImage($request->file('image')) : null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.collections.index')->with('success', 'Collection created successfully.');
    }

    public function show(string $id)
    {
        $collection = Collection::with(['products' => function($query) {
            $query->with('brand', 'product_images')->orderBy('id', 'asc');
        }])->findOrFail($id);

        return inertia('Admin/Collections/Show', [
            'collection' => $collection
        ]);
    }

    public function edit(string $id)
    {
        $collection = Collection::findOrFail($id);
        return inertia('Admin/Collections/Edit', [
            'collection' => $collection
        ]);
    }

    public function update(Request $request, string $id)
    {
        $collection = Collection::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255|unique:collections,name,' . $id,
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'remove_image' => 'boolean',
        ]);

        $image = $collection->image;
        if ($request->hasFile('image')) {
            // New photo replaces the old one
            $this->deleteImage($image);
            $image = $this->storeImage($request->file('image'));
        } elseif ($request->boolean('remove_image')) {
            $this->deleteImage($image);
            $image = null;
        }

        $collection->update([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
            'image' => $image,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.collections.index')->with('success', 'Collection updated successfully.');
    }

    public function destroy(string $id)
    {
        $collection = Collection::findOrFail($id);

        if ($collection->products()->exists()) {
            return redirect()->route('admin.collections.index')->with('error', 'Cannot delete collection. It has associated products.');
        }

        $this->deleteImage($collection->image);
        $collection->delete();

        return redirect()->route('admin.collections.index')->with('success', 'Collection deleted successfully.');
    }

    /**
     * Move an uploaded photo into public/collection_images and return its public path.
     */
    private function storeImage(UploadedFile $file): string
    {
        $name = time() . '-' . Str::random(10) . '.' . $file->getClientOriginalExtension();
        $file->move(public_path(self::IMAGE_DIR), $name);

        return self::IMAGE_DIR . '/' . $name;
    }

    /**
     * Remove a previously stored photo, only ever inside public/collection_images.
     */
    private function deleteImage(?string $path): void
    {
        if ($path && str_starts_with($path, self::IMAGE_DIR . '/')) {
            File::delete(public_path($path));
        }
    }
}
