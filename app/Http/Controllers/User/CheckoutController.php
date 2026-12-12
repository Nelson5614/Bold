<?php

namespace App\Http\Controllers\User;

use App\Helpers\Cart;
use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\UserAddress;
use App\Services\IveriLite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;

class CheckoutController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $cartItems = Cart::lines();

        if ($cartItems->isEmpty()) {
            return redirect()->route('home')->with('info', 'Your cart is empty');
        }

        return Inertia::render('User/Checkout', [
            'cartItems' => $cartItems,
            'userAddresses' => $user ? UserAddress::where('user_id', $user->id)->get() : [],
        ]);
    }

    // Creates the order, then sends the customer on to pay by card with iVeri
    public function process(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login')
                ->with('error', 'You should login or register before checkout')
                ->with('intended_url', route('checkout.index'));
        }

        $validated = $request->validate([
            'user_address_id' => ['required', 'exists:user_addresses,id,user_id,' . $user->id],
        ]);

        $lines = Cart::lines();
        if ($lines->isEmpty()) {
            return redirect()->route('home')->with('error', 'Your cart is empty');
        }

        try {
            $order = DB::transaction(function () use ($user, $validated, $lines) {
                // An earlier unpaid checkout is replaced by this one
                Order::where('created_by', $user->id)->where('status', 'pending_payment')->update(['status' => 'cancelled']);

                $order = Order::create([
                    'total' => Cart::total($lines),
                    'status' => 'pending_payment',
                    'session_id' => session()->getId(),
                    'user_address_id' => $validated['user_address_id'],
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                ]);

                foreach ($lines as $line) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $line['product_id'],
                        'product_variant_id' => $line['variant_id'],
                        'variant_label' => $line['label'],
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['price'],
                    ]);
                }

                return $order;
            });
        } catch (\Throwable $e) {
            Log::error('Checkout failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);

            return redirect()->route('checkout.index')->with('error', 'There was an error processing your order. Please try again.');
        }

        // The bag is kept until the payment goes through
        return redirect()->route('checkout.payment', $order);
    }

    // A new payment attempt each visit: iVeri needs a unique reference per request
    public function payment(Request $request, Order $order)
    {
        abort_unless($order->created_by === $request->user()->id, 404);

        if ($order->status !== 'pending_payment') {
            return redirect()->route('checkout.success', ['order' => $order->id]);
        }

        if (! IveriLite::isConfigured()) {
            return redirect()->route('checkout.failed', ['order' => $order->id, 'reason' => 'unavailable']);
        }

        $order->payments()->where('status', 'pending')->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        $payment = $order->payments()->create([
            // Ecom_ConsumerOrderID allows 20 characters
            'transaction_id' => 'BC' . $order->id . '-' . Str::upper(Str::random(8)),
            'payment_method' => 'iveri',
            'amount' => $order->total,
            'currency' => config('iveri.currency') ?: 'LSL',
            'status' => 'pending',
        ]);

        return Inertia::render('User/CheckoutPayment', [
            'order' => $order->only('id', 'total'),
            'gatewayUrl' => config('iveri.gateway_url'),
            'fields' => app(IveriLite::class)->formFields($order, $payment),
        ]);
    }

    public function success(Request $request)
    {
        $order = Order::with(['orderItems.product.product_images', 'orderItems.variant.colour', 'userAddress', 'payment'])
            ->where('created_by', $request->user()->id)
            ->findOrFail($request->query('order'));

        if (! in_array($order->status, ['awaiting_confirmation', 'paid', 'processing', 'completed'], true)) {
            return redirect()->route('checkout.failed', ['order' => $order->id]);
        }

        // Empty the bag once, the first time the customer lands here after paying
        if ($request->session()->pull('cart_cleared_for') !== $order->id) {
            CartItem::where('user_id', $request->user()->id)->delete();
        }
        $request->session()->put('cart_cleared_for', $order->id);

        return Inertia::render('User/CheckoutSuccess', [
            'order' => $order,
        ]);
    }

    // Declined, network trouble or a form error: the order stays unpaid and can be retried
    public function failed(Request $request)
    {
        $order = Order::with('payment')
            ->where('created_by', $request->user()->id)
            ->findOrFail($request->query('order'));

        return Inertia::render('User/CheckoutCancel', [
            'order' => $order->only('id', 'total', 'status'),
            'reason' => $request->query('reason', 'declined'),
            'message' => $order->payment?->status === 'failed' ? $order->payment->error_message : null,
            'canRetry' => $order->status === 'pending_payment',
        ]);
    }
}
