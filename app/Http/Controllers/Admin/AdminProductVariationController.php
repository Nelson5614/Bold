<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductColour;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Colours (with photos), sizes and stock per colour + size for one product.
 */
class AdminProductVariationController extends Controller
{
    public function edit(Product $product)
    {
        $product->load('colours', 'variants');

        $stock = [];
        foreach ($product->variants as $variant) {
            $stock[($variant->product_colour_id ?? 'none') . '|' . ($variant->size ?? '')] = $variant->quantity;
        }

        return inertia('Admin/Products/Variations', [
            'product' => $product->only('id', 'title', 'public_id'),
            'colours' => $product->colours->map(fn (ProductColour $colour) => [
                'key' => (string) $colour->id,
                'id' => $colour->id,
                'name' => $colour->name,
                'image' => $colour->image,
            ]),
            // Sizes in the order they were first added
            'sizes' => $product->variants->sortBy('id')->pluck('size')->filter()->unique()->values(),
            'stock' => (object) $stock,
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'colours' => 'array',
            'colours.*.key' => 'required|string',
            'colours.*.id' => 'nullable|integer',
            'colours.*.name' => 'required|string|max:100',
            'colours.*.file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'colours.*.remove_image' => 'boolean',
            'sizes' => 'array',
            'sizes.*' => 'string|max:20',
            'stock' => 'array',
            'stock.*' => 'nullable|integer|min:0',
        ]);

        DB::transaction(function () use ($request, $product, $data) {
            // 1. Colours: update kept ones, create new ones, delete removed ones
            $existing = $product->colours()->get()->keyBy('id');
            $keyToId = [];
            $keptIds = [];

            foreach ($data['colours'] ?? [] as $index => $row) {
                $colour = isset($row['id']) && $existing->has($row['id'])
                    ? $existing->get($row['id'])
                    : new ProductColour(['product_id' => $product->id]);

                $colour->name = trim($row['name']);
                $colour->sort = $index;

                if ($file = $request->file("colours.$index.file")) {
                    $this->deleteImage($colour->image);
                    $colour->image = $this->storeImage($file);
                } elseif (! empty($row['remove_image'])) {
                    $this->deleteImage($colour->image);
                    $colour->image = null;
                }

                $colour->save();
                $keyToId[$row['key']] = $colour->id;
                $keptIds[] = $colour->id;
            }

            foreach ($existing->except($keptIds) as $removed) {
                $this->deleteImage($removed->image);
                $removed->delete(); // its variants go with it (cascade)
            }

            // 2. Variations: every colour × size combination, with its stock
            $sizes = collect($data['sizes'] ?? [])->map(fn ($size) => trim($size))->filter()->unique()->values();
            $colourIds = $keptIds ?: [null];
            $sizeList = $sizes->isNotEmpty() ? $sizes->all() : [null];
            $stock = $data['stock'] ?? [];
            $idToKey = array_flip($keyToId);

            $wanted = [];
            if ($keptIds || $sizes->isNotEmpty()) {
                foreach ($colourIds as $colourId) {
                    foreach ($sizeList as $size) {
                        $stockKey = ($colourId ? $idToKey[$colourId] : 'none') . '|' . ($size ?? '');
                        $variant = $product->variants()->updateOrCreate(
                            ['product_colour_id' => $colourId, 'size' => $size],
                            ['quantity' => (int) ($stock[$stockKey] ?? 0)],
                        );
                        $wanted[] = $variant->id;
                    }
                }
            }
            $product->variants()->whereNotIn('id', $wanted)->delete();

            // 3. The product's own stock is the total across its variations
            if ($wanted) {
                $product->update(['quantity' => $product->variants()->sum('quantity')]);
            }
        });

        return redirect()->route('admin.products.variations.edit', $product)->with('success', 'Colours and sizes saved.');
    }

    private function storeImage($file): string
    {
        $name = 'colour-' . time() . '-' . Str::random(8) . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('product_images'), $name);

        return 'product_images/' . $name;
    }

    /** Only ever removes colour photos uploaded here. */
    private function deleteImage(?string $path): void
    {
        if ($path && str_starts_with($path, 'product_images/colour-')) {
            File::delete(public_path($path));
        }
    }
}
