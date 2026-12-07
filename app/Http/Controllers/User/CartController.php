<?php

namespace App\Http\Controllers\User;

use App\Helpers\Cart;
use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\UserAddress;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CartController extends Controller
{
    public function view(Request $request)
    {
        $user = $request->user();
        $lines = Cart::lines();

        if ($lines->isEmpty()) {
            return redirect()->route('home')->with('info', 'your cart is empty');
        }

        return Inertia::render('User/CartList', [
            'cartItems' => $lines,
            'userAddress' => $user ? UserAddress::where('user_id', $user->id)->latest()->first() : null,
        ]);
    }

    public function store(Request $request, Product $product)
    {
        $quantity = max(1, $request->integer('quantity', 1));

        // Products with colours/sizes must be added as a specific variation of that product
        $variant = null;
        if ($product->hasVariations()) {
            $variant = $product->variants()->find($request->input('variant_id'));
            if (! $variant) {
                return redirect()->back()->with('error', 'Please choose a colour and size.');
            }
        }

        $stock = $variant ? $variant->quantity : $product->quantity;
        $inBag = Cart::lines()->firstWhere('key', $product->id . '-' . ($variant?->id ?? 0))['quantity'] ?? 0;
        if ($inBag + $quantity > $stock) {
            return redirect()->back()->with('error', 'Sorry, there is not enough stock for that.');
        }

        if ($user = $request->user()) {
            $line = CartItem::firstOrNew([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
            ]);
            $line->quantity = ($line->exists ? $line->quantity : 0) + $quantity;
            $line->save();
        } else {
            $cartItems = Cart::getCookieCartItems();
            $found = false;
            foreach ($cartItems as &$item) {
                if ($this->sameLine($item, $product, $variant?->id)) {
                    $item['quantity'] += $quantity;
                    $found = true;
                    break;
                }
            }
            unset($item);

            if (! $found) {
                $cartItems[] = [
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'quantity' => $quantity,
                ];
            }
            Cart::setCookieCartItems($cartItems);
        }

        return redirect()->back()->with('success', 'cart added successfully');
    }

    public function update(Request $request, Product $product)
    {
        $quantity = max(1, $request->integer('quantity'));
        $variantId = $request->input('variant_id') ?: null;

        if ($user = $request->user()) {
            CartItem::where(['user_id' => $user->id, 'product_id' => $product->id, 'product_variant_id' => $variantId])
                ->update(['quantity' => $quantity]);
        } else {
            $cartItems = Cart::getCookieCartItems();
            foreach ($cartItems as &$item) {
                if ($this->sameLine($item, $product, $variantId)) {
                    $item['quantity'] = $quantity;
                    break;
                }
            }
            unset($item);
            Cart::setCookieCartItems($cartItems);
        }

        return redirect()->back();
    }

    public function destroy(Request $request, Product $product)
    {
        $variantId = $request->input('variant_id') ?: null;

        if ($user = $request->user()) {
            CartItem::where(['user_id' => $user->id, 'product_id' => $product->id, 'product_variant_id' => $variantId])->delete();
            $remaining = CartItem::where('user_id', $user->id)->count();
        } else {
            $cartItems = array_values(array_filter(
                Cart::getCookieCartItems(),
                fn (array $item) => ! $this->sameLine($item, $product, $variantId)
            ));
            Cart::setCookieCartItems($cartItems);
            $remaining = count($cartItems);
        }

        return $remaining > 0
            ? redirect()->back()->with('success', 'item removed successfully')
            : redirect()->route('home')->with('info', 'your cart is empty');
    }

    /**
     * A guest bag line matches when both the product and the variation (or lack of one) match.
     */
    private function sameLine(array $item, Product $product, $variantId): bool
    {
        return (int) $item['product_id'] === $product->id
            && (int) ($item['variant_id'] ?? 0) === (int) ($variantId ?? 0);
    }
}
