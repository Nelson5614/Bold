<?php

namespace App\Helpers;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

/**
 * The shopper's bag. Signed-in shoppers' lines live in cart_items; guests' lines live in a cookie.
 * A line is a product plus, for products with colours/sizes, the chosen variation.
 */
class Cart
{
    public static function getCount(): int
    {
        if ($user = Auth::user()) {
            return (int) CartItem::whereUserId($user->id)->sum('quantity');
        }

        return (int) collect(self::getCookieCartItems())->sum('quantity');
    }

    /**
     * Every bag line, resolved against current products and variations (lines whose
     * product or variation no longer exists are dropped).
     */
    public static function lines(): Collection
    {
        $user = Auth::user();
        $raw = $user
            ? CartItem::whereUserId($user->id)->orderBy('id')->get()->map(fn (CartItem $item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'variant_id' => $item->product_variant_id,
                'quantity' => $item->quantity,
            ])
            : collect(self::getCookieCartItems())->map(fn (array $item) => [
                'id' => null,
                'product_id' => $item['product_id'],
                'variant_id' => $item['variant_id'] ?? null,
                'quantity' => $item['quantity'],
            ]);

        $products = Product::with('product_images')->whereIn('id', $raw->pluck('product_id'))->get()->keyBy('id');
        $variants = ProductVariant::with('colour')->whereIn('id', $raw->pluck('variant_id')->filter())->get()->keyBy('id');

        return $raw->map(function (array $line) use ($products, $variants, $user) {
            $product = $products->get($line['product_id']);
            $variant = $line['variant_id'] ? $variants->get($line['variant_id']) : null;
            if (! $product || ($line['variant_id'] && ! $variant)) {
                return null;
            }

            return [
                'key' => $product->id . '-' . ($variant?->id ?? 0),
                'id' => $line['id'],
                'user_id' => $user?->id,
                'product_id' => $product->id,
                'variant_id' => $variant?->id,
                'label' => $variant?->label(),
                'image' => $variant?->colour?->image ?? $product->product_images->first()?->image,
                'stock' => $variant ? $variant->quantity : $product->quantity,
                'quantity' => (int) $line['quantity'],
                'price' => $product->price,
                'product' => $product,
            ];
        })->filter()->values();
    }

    public static function total(?Collection $lines = null): float
    {
        return (float) ($lines ?? self::lines())->sum(fn (array $line) => $line['price'] * $line['quantity']);
    }

    public static function getCookieCartItems(): array
    {
        return json_decode(request()->cookie('cart_items', '[]'), true) ?: [];
    }

    public static function setCookieCartItems(array $cartItems): void
    {
        Cookie::queue('cart_items', json_encode(array_values($cartItems)), 60 * 24 * 30);
    }

    public static function clearCookieCartItems(): void
    {
        Cookie::queue(Cookie::forget('cart_items'));
    }

    /**
     * Copy a guest's cookie bag into their account after signing in (same product + variation merges).
     */
    public static function moveCartItemsIntoDb(): void
    {
        $user = Auth::user();
        foreach (self::getCookieCartItems() as $item) {
            $line = CartItem::firstOrNew([
                'user_id' => $user->id,
                'product_id' => $item['product_id'],
                'product_variant_id' => $item['variant_id'] ?? null,
            ]);
            $line->quantity = ($line->exists ? $line->quantity : 0) + $item['quantity'];
            $line->save();
        }
        self::clearCookieCartItems();
    }
}
