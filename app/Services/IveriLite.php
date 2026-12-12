<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class IveriLite
{
    // Lite_Payment_Card_Status values and the return URL iVeri uses for each (Lite Developer's Guide)
    public const APPROVED = 0;
    private const TRY_LATER = [1, 2, 5, 9];
    private const FORM_ERROR = 255;

    public static function isConfigured(): bool
    {
        return filled(config('iveri.application_id'));
    }

    public static function cents(float|string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    // Fields for the form the customer's browser posts to the gateway
    public function formFields(Order $order, Payment $payment): array
    {
        $order->loadMissing('orderItems.product', 'createdBy');
        $total = self::cents($order->total);

        $fields = [
            'Lite_Merchant_ApplicationId' => config('iveri.application_id'),
            'Lite_Order_Amount' => $total,
            'Lite_Merchant_Trace' => $payment->transaction_id,
            'Ecom_ConsumerOrderID' => $payment->transaction_id,
            // Required by the Nedbank gateway even when we set Ecom_ConsumerOrderID ourselves
            'Lite_ConsumerOrderID_PreFix' => 'BC',
            'Ecom_BillTo_Online_Email' => $order->createdBy?->email,
            'Ecom_Payment_Card_Protocols' => 'IVERI',
            'Ecom_TransactionComplete' => 'False',
            'Lite_Website_Successful_Url' => route('payments.iveri.return', 'success'),
            'Lite_Website_Fail_Url' => route('payments.iveri.return', 'fail'),
            'Lite_Website_TryLater_Url' => route('payments.iveri.return', 'trylater'),
            'Lite_Website_Error_Url' => route('payments.iveri.return', 'error'),
        ];

        if (config('iveri.currency')) {
            $fields['Lite_Currency_AlphaCode'] = config('iveri.currency');
        }

        // Line items must add up to Lite_Order_Amount exactly; otherwise send the order as one line
        $lines = $order->orderItems->map(fn ($item) => [
            'product' => mb_substr(trim(($item->product?->title ?? 'Item') . ($item->variant_label ? " – {$item->variant_label}" : '')), 0, 255),
            'quantity' => (int) $item->quantity,
            'amount' => self::cents($item->unit_price),
        ]);
        if ($lines->isEmpty() || $lines->sum(fn ($line) => $line['quantity'] * $line['amount']) !== $total) {
            $lines = collect([['product' => "Bold Couture order #{$order->id}", 'quantity' => 1, 'amount' => $total]]);
        }

        foreach ($lines->values() as $index => $line) {
            $n = $index + 1;
            $fields["Lite_Order_LineItems_Product_{$n}"] = $line['product'];
            $fields["Lite_Order_LineItems_Quantity_{$n}"] = $line['quantity'];
            $fields["Lite_Order_LineItems_Amount_{$n}"] = $line['amount'];
        }

        return $fields;
    }

    // Asks the gateway directly for a payment's result ("Query Transaction Status" in the Lite guide).
    // The gateway answers with an HTML form whose hidden inputs hold the result fields.
    // Returns those fields with lower-case keys, or null if the gateway couldn't be reached or read.
    public function queryStatus(string $trace): ?array
    {
        try {
            $response = Http::asForm()->timeout(15)->post(config('iveri.query_url'), [
                'Lite_Merchant_ApplicationId' => config('iveri.application_id'),
                'Lite_Merchant_Trace' => $trace,
            ]);
        } catch (\Throwable $e) {
            Log::warning('iVeri status lookup failed', ['trace' => $trace, 'error' => $e->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('iVeri status lookup returned an error', ['trace' => $trace, 'http_status' => $response->status()]);

            return null;
        }

        $fields = [];
        preg_match_all('/<input\b[^>]*>/i', $response->body(), $tags);
        foreach ($tags[0] as $tag) {
            if (preg_match('/\bname="([^"]*)"/i', $tag, $name) && preg_match('/\bvalue="([^"]*)"/i', $tag, $value)) {
                $fields[$name[1]] = html_entity_decode($value[1], ENT_QUOTES | ENT_HTML5);
            }
        }

        if (! isset(self::normalise($fields)['lite_payment_card_status'])) {
            Log::warning('iVeri status lookup gave no result', ['trace' => $trace]);

            return null;
        }

        return self::normalise($fields);
    }

    // Reasons a gateway result does not prove this payment was approved; empty means it does
    public static function problems(Payment $payment, array $result): array
    {
        $problems = [];
        $status = $result['lite_payment_card_status'] ?? null;
        if ((string) $status !== (string) self::APPROVED) {
            $description = $result['lite_result_description'] ?? '';
            $problems[] = "Nedbank does not show this payment as approved (status {$status}" . ($description !== '' ? ": {$description}" : '') . ').';
        }
        if (strcasecmp((string) self::trace($result), (string) $payment->transaction_id) !== 0) {
            $problems[] = 'Reference returned does not match this payment.';
        }
        if (! isset($result['lite_order_amount']) || (int) $result['lite_order_amount'] !== self::cents($payment->amount)) {
            $problems[] = 'Amount returned (' . ($result['lite_order_amount'] ?? 'none') . ' cents) does not match the order (' . self::cents($payment->amount) . ' cents).';
        }
        $appId = $result['lite_merchant_applicationid'] ?? null;
        if ($appId !== null && strcasecmp(trim($appId, '{}'), trim((string) config('iveri.application_id'), '{}')) !== 0) {
            $problems[] = 'Application ID returned does not match this store.';
        }

        return $problems;
    }

    // iVeri's result fields with lower-case keys, so the casing iVeri uses doesn't matter
    public static function normalise(array $input): array
    {
        return array_change_key_case($input, CASE_LOWER);
    }

    public static function trace(array $result): ?string
    {
        return $result['lite_merchant_trace'] ?? $result['ecom_consumerorderid'] ?? $result['merchantreference'] ?? null;
    }

    // success | trylater | error | declined
    public static function outcome(?int $status): string
    {
        return match (true) {
            $status === self::APPROVED => 'success',
            in_array($status, self::TRY_LATER, true) => 'trylater',
            $status === self::FORM_ERROR, $status === null => 'error',
            default => 'declined',
        };
    }
}
