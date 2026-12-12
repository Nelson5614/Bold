<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\IveriLite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

// iVeri sends the customer's browser back here after the card page (GET or POST).
// The session cookie isn't sent on a cross-site POST, so the payment is found by its trace, not the logged-in user.
class IveriReturnController extends Controller
{
    // The result fields iVeri documents; anything else posted is ignored
    private const KEEP = [
        'lite_merchant_applicationid', 'lite_merchant_trace', 'merchantreference', 'ecom_consumerorderid',
        'lite_order_amount', 'lite_order_terminal', 'lite_order_authorisationcode', 'lite_bankreference',
        'lite_transactiondate', 'lite_transactionindex', 'lite_payment_card_status', 'lite_result_description',
        'ecom_payment_card_number',
    ];

    public function __invoke(Request $request, string $outcome)
    {
        $result = IveriLite::normalise($request->all());
        $payment = Payment::with('order')
            ->where('payment_method', 'iveri')
            ->where('transaction_id', IveriLite::trace($result))
            ->first();

        if (! $payment) {
            Log::warning('iVeri return for an unknown payment', ['outcome' => $outcome, 'trace' => IveriLite::trace($result)]);

            return redirect()->route('orders.index')->with('error', "We couldn't match that payment to an order. If you were charged, message us on WhatsApp.");
        }

        // Already handled (e.g. the customer refreshed the page)
        if ($payment->status !== 'pending') {
            return $this->redirectFor($payment);
        }

        $status = isset($result['lite_payment_card_status']) && is_numeric($result['lite_payment_card_status'])
            ? (int) $result['lite_payment_card_status']
            : null;
        $data = array_intersect_key($result, array_flip(self::KEEP));
        $description = $result['lite_result_description'] ?? null;

        if (IveriLite::outcome($status) === 'success') {
            // The browser's word isn't proof (anyone can post this), so ask Nedbank about our own reference
            $confirmed = app(IveriLite::class)->queryStatus($payment->transaction_id);
            $problems = $confirmed === null
                ? array_merge(['Could not reach Nedbank to confirm this payment; check it in iVeri BackOffice.'], IveriLite::problems($payment, $result))
                : IveriLite::problems($payment, $confirmed);

            $payment->update([
                'callback_data' => array_intersect_key($confirmed ?? $result, array_flip(self::KEEP)),
                'error_message' => $problems ? implode(' ', $problems) : null,
            ]);

            if (! $problems) {
                // Nedbank confirmed it: approved, for this order's amount, to this store
                $payment->order->markPaid($payment);

                return $this->redirectFor($payment->fresh());
            }

            // Anything doubtful waits for an admin to check iVeri BackOffice (Admin > Orders)
            $payment->update(['status' => 'awaiting_confirmation']);
            $payment->order->update(['status' => 'awaiting_confirmation']);
            Log::warning('iVeri payment could not be confirmed automatically', ['payment_id' => $payment->id, 'problems' => $problems]);

            return $this->redirectFor($payment);
        }

        $payment->update([
            'status' => 'failed',
            'callback_data' => $data,
            'error_message' => $description ?: 'Payment was not completed.',
        ]);

        return redirect()->route('checkout.failed', [
            'order' => $payment->order_id,
            'reason' => IveriLite::outcome($status),
        ]);
    }

    private function redirectFor(Payment $payment)
    {
        return in_array($payment->status, ['awaiting_confirmation', 'success'], true)
            ? redirect()->route('checkout.success', ['order' => $payment->order_id])
            : redirect()->route('checkout.failed', ['order' => $payment->order_id]);
    }
}
