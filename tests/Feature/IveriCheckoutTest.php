<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IveriCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private const APP_ID = '{11111111-2222-3333-4444-555555555555}';

    private User $customer;
    private UserAddress $address;
    private Product $pyjamas;
    private ProductVariant $lilacMedium;

    protected function setUp(): void
    {
        parent::setUp();
        config(['iveri.application_id' => self::APP_ID, 'iveri.currency' => 'LSL']);
        Http::preventStrayRequests();

        $this->customer = User::factory()->create();
        $this->address = UserAddress::create([
            'type' => 'shipping', 'address' => '1 Kingsway', 'city' => 'Maseru', 'state' => 'Maseru', 'zip' => '100', 'user_id' => $this->customer->id,
        ]);

        $this->pyjamas = Product::create(['title' => 'Satin Pyjama Set', 'slug' => 'satin-pyjama-set', 'price' => 600, 'quantity' => 10, 'is_published' => 1, 'instock' => 1]);
        $lilac = $this->pyjamas->colours()->create(['name' => 'Lilac', 'sort' => 0]);
        $this->lilacMedium = $this->pyjamas->variants()->create(['product_colour_id' => $lilac->id, 'size' => 'M', 'quantity' => 5]);

        CartItem::create(['user_id' => $this->customer->id, 'product_id' => $this->pyjamas->id, 'product_variant_id' => $this->lilacMedium->id, 'quantity' => 2]);
    }

    private function checkout(): Order
    {
        $this->actingAs($this->customer)
            ->post(route('checkout.process'), ['user_address_id' => $this->address->id])
            ->assertRedirect();

        return Order::latest('id')->firstOrFail();
    }

    // Opens the hand-off page and returns the fields that would be posted to iVeri
    private function startPayment(Order $order): array
    {
        $response = $this->actingAs($this->customer)->get(route('checkout.payment', $order))->assertOk();

        return $response->viewData('page')['props']['fields'];
    }

    // Nedbank's status lookup answers with an auto-submitting form of hidden inputs (same shape as the live gateway)
    private function nedbankSays(array $fields): void
    {
        $inputs = collect($fields)->map(fn ($value, $name) => '<input name="' . $name . '" type="hidden" value="' . e($value) . '">')->implode('');
        Http::fake([config('iveri.query_url') => Http::response(
            '<html><head></head><body onload="document.frmAuthoriseInfo.submit()"><form name="frmAuthoriseInfo" method="post" action="">' . $inputs . '</form></body></html>'
        )]);
    }

    private function nedbankApproves(array $fields, string $amount = '120000'): void
    {
        $this->nedbankSays([
            'Lite_Merchant_ApplicationId' => self::APP_ID,
            'Lite_Merchant_Trace' => $fields['Lite_Merchant_Trace'],
            'MerchantReference' => $fields['Lite_Merchant_Trace'],
            'Lite_Order_Amount' => $amount,
            'Lite_Order_AuthorisationCode' => '079434',
            'Lite_TransactionIndex' => 'ABC-123',
            'Lite_Payment_Card_Status' => '0',
            'Lite_Result_Description' => 'Approved',
        ]);
    }

    private function approvedReturn(array $fields): array
    {
        return [
            'LITE_MERCHANT_APPLICATIONID' => self::APP_ID,
            'LITE_MERCHANT_TRACE' => $fields['Lite_Merchant_Trace'],
            'LITE_ORDER_AMOUNT' => '120000',
            'LITE_PAYMENT_CARD_STATUS' => '0',
            'LITE_RESULT_DESCRIPTION' => 'Approved',
        ];
    }

    public function test_checkout_creates_an_unpaid_order_and_keeps_the_bag(): void
    {
        $order = $this->checkout();

        $this->assertSame('pending_payment', $order->status);
        $this->assertEquals(1200, $order->total);
        $this->assertSame('Lilac / M', $order->orderItems->first()->variant_label);
        $this->assertSame(1, CartItem::where('user_id', $this->customer->id)->count());
    }

    public function test_checkout_rejects_another_customers_address(): void
    {
        $someoneElse = UserAddress::create(['type' => 'shipping', 'address' => 'x', 'city' => 'x', 'state' => 'x', 'zip' => 'x', 'user_id' => User::factory()->create()->id]);

        $this->actingAs($this->customer)
            ->post(route('checkout.process'), ['user_address_id' => $someoneElse->id])
            ->assertSessionHasErrors('user_address_id');
    }

    public function test_payment_page_sends_amounts_in_cents_with_line_items(): void
    {
        $fields = $this->startPayment($this->checkout());

        $this->assertSame(self::APP_ID, $fields['Lite_Merchant_ApplicationId']);
        $this->assertSame(120000, $fields['Lite_Order_Amount']);
        $this->assertSame('Satin Pyjama Set – Lilac / M', $fields['Lite_Order_LineItems_Product_1']);
        $this->assertSame(2, $fields['Lite_Order_LineItems_Quantity_1']);
        $this->assertSame(60000, $fields['Lite_Order_LineItems_Amount_1']);
        $this->assertSame('LSL', $fields['Lite_Currency_AlphaCode']);
        $this->assertSame($this->customer->email, $fields['Ecom_BillTo_Online_Email']);
        $this->assertSame($fields['Lite_Merchant_Trace'], $fields['Ecom_ConsumerOrderID']);
        $this->assertLessThanOrEqual(20, strlen($fields['Ecom_ConsumerOrderID']));
        $this->assertSame('BC', $fields['Lite_ConsumerOrderID_PreFix']);
        $this->assertStringEndsWith('/payments/iveri/return/success', $fields['Lite_Website_Successful_Url']);
    }

    public function test_approved_return_confirmed_by_nedbank_marks_the_order_paid(): void
    {
        $order = $this->checkout();
        $fields = $this->startPayment($order);
        $this->nedbankApproves($fields);

        // A cross-site POST from iVeri: no session, no CSRF token
        $this->post(route('payments.iveri.return', 'success'), $this->approvedReturn($fields))
            ->assertRedirect(route('checkout.success', ['order' => $order->id]));

        // The server asked Nedbank about our own reference
        Http::assertSent(fn (HttpRequest $request) => $request->url() === config('iveri.query_url')
            && $request['Lite_Merchant_Trace'] === $fields['Lite_Merchant_Trace']
            && $request['Lite_Merchant_ApplicationId'] === self::APP_ID);

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertSame('success', $order->payment->status);
        $this->assertNotNull($order->payment->processed_at);
        $this->assertNull($order->payment->error_message);
        $this->assertSame('079434', $order->payment->callback_data['lite_order_authorisationcode']);
        $this->assertSame(3, $this->lilacMedium->fresh()->quantity);
        $this->assertSame(8, $this->pyjamas->fresh()->quantity);

        // Landing on the success page empties the bag
        $this->actingAs($this->customer)->get(route('checkout.success', ['order' => $order->id]))->assertOk();
        $this->assertSame(0, CartItem::where('user_id', $this->customer->id)->count());
    }

    public function test_a_forged_success_that_nedbank_does_not_confirm_is_not_paid(): void
    {
        $order = $this->checkout();
        $fields = $this->startPayment($order);
        // What Nedbank answers for a reference it never approved
        $this->nedbankSays(['Lite_Merchant_Trace' => $fields['Lite_Merchant_Trace'], 'Lite_Payment_Card_Status' => '-255']);

        $this->post(route('payments.iveri.return', 'success'), $this->approvedReturn($fields));

        $order->refresh();
        $this->assertSame('awaiting_confirmation', $order->status);
        $this->assertSame('awaiting_confirmation', $order->payment->status);
        $this->assertStringContainsString('does not show this payment as approved', $order->payment->error_message);
        $this->assertSame(5, $this->lilacMedium->fresh()->quantity);
    }

    public function test_a_payment_nedbank_confirms_for_a_different_amount_is_not_paid(): void
    {
        $order = $this->checkout();
        $fields = $this->startPayment($order);
        $this->nedbankApproves($fields, amount: '100');

        $this->post(route('payments.iveri.return', 'success'), $this->approvedReturn($fields));

        $order->refresh();
        $this->assertSame('awaiting_confirmation', $order->status);
        $this->assertStringContainsString('does not match the order', $order->payment->error_message);
        $this->assertSame(5, $this->lilacMedium->fresh()->quantity);
    }

    public function test_when_nedbank_cannot_be_reached_the_payment_waits_for_an_admin(): void
    {
        $order = $this->checkout();
        $fields = $this->startPayment($order);
        Http::fake([config('iveri.query_url') => Http::response('Service unavailable', 503)]);

        $this->post(route('payments.iveri.return', 'success'), $this->approvedReturn($fields))
            ->assertRedirect(route('checkout.success', ['order' => $order->id]));

        $order->refresh();
        $this->assertSame('awaiting_confirmation', $order->status);
        $this->assertStringContainsString('Could not reach Nedbank', $order->payment->error_message);
        $this->assertSame(5, $this->lilacMedium->fresh()->quantity);
    }

    public function test_a_page_without_result_fields_counts_as_unreachable(): void
    {
        $order = $this->checkout();
        $fields = $this->startPayment($order);
        // e.g. the gateway's bot-protection page instead of a result
        Http::fake([config('iveri.query_url') => Http::response('<html><script src="/TSbd/x"></script></html>')]);

        $this->post(route('payments.iveri.return', 'success'), $this->approvedReturn($fields));

        $this->assertSame('awaiting_confirmation', $order->fresh()->status);
        $this->assertStringContainsString('Could not reach Nedbank', $order->fresh()->payment->error_message);
    }

    public function test_declined_card_keeps_the_order_open_for_another_try(): void
    {
        $order = $this->checkout();
        $fields = $this->startPayment($order);

        $this->post(route('payments.iveri.return', 'fail'), [
            'Lite_Merchant_Trace' => $fields['Lite_Merchant_Trace'],
            'Lite_Payment_Card_Status' => '4',
            'Lite_Result_Description' => 'Denied',
        ])->assertRedirect(route('checkout.failed', ['order' => $order->id, 'reason' => 'declined']));

        $this->assertSame('pending_payment', $order->fresh()->status);
        $this->assertSame('failed', $order->fresh()->payment->status);
        // Nothing to confirm for a decline
        Http::assertNothingSent();

        // Trying again starts a fresh attempt with a new reference
        $retry = $this->startPayment($order->fresh());
        $this->assertNotSame($fields['Lite_Merchant_Trace'], $retry['Lite_Merchant_Trace']);
        $this->assertSame(2, $order->payments()->count());
    }

    // iVeri's return is a cross-site POST without the session cookie; answering it with a new
    // session cookie would replace the customer's and log them out mid-checkout
    public function test_the_return_does_not_replace_the_customers_session_cookie(): void
    {
        $order = $this->checkout();
        $fields = $this->startPayment($order);
        $this->nedbankApproves($fields);

        $this->post(route('payments.iveri.return', 'success'), $this->approvedReturn($fields))
            ->assertRedirect(route('checkout.success', ['order' => $order->id]))
            ->assertCookieMissing(config('session.cookie'))
            ->assertCookieMissing('XSRF-TOKEN');
    }

    public function test_network_error_status_goes_to_try_later(): void
    {
        $order = $this->checkout();
        $fields = $this->startPayment($order);

        $this->post(route('payments.iveri.return', 'trylater'), [
            'Lite_Merchant_Trace' => $fields['Lite_Merchant_Trace'],
            'Lite_Payment_Card_Status' => '9',
        ])->assertRedirect(route('checkout.failed', ['order' => $order->id, 'reason' => 'trylater']));
    }

    public function test_unknown_reference_changes_nothing(): void
    {
        $order = $this->checkout();
        $this->startPayment($order);

        $this->post(route('payments.iveri.return', 'success'), [
            'Lite_Merchant_Trace' => 'BC999-FORGED',
            'Lite_Payment_Card_Status' => '0',
        ])->assertRedirect(route('orders.index'));

        $this->assertSame('pending_payment', $order->fresh()->status);
    }

    public function test_a_repeated_return_does_not_change_a_handled_payment(): void
    {
        $order = $this->checkout();
        $fields = $this->startPayment($order);
        $this->nedbankApproves($fields);
        $approved = $this->approvedReturn($fields);

        // e.g. the customer refreshes, or posts an old result again
        $this->post(route('payments.iveri.return', 'success'), $approved);
        $this->post(route('payments.iveri.return', 'success'), $approved);
        $this->post(route('payments.iveri.return', 'fail'), ['LITE_PAYMENT_CARD_STATUS' => '4'] + $approved);

        $this->assertSame('success', $order->fresh()->payment->status);
        $this->assertSame('paid', $order->fresh()->status);
        // Stock comes off once, and Nedbank is asked once
        $this->assertSame(3, $this->lilacMedium->fresh()->quantity);
        Http::assertSentCount(1);
    }

    // The fallback when Nedbank couldn't be asked: an admin checks BackOffice and confirms by hand
    public function test_admin_confirmation_marks_paid_and_takes_stock_off_once(): void
    {
        $order = $this->checkout();
        $fields = $this->startPayment($order);
        Http::fake([config('iveri.query_url') => Http::response('', 503)]);
        $this->post(route('payments.iveri.return', 'success'), $this->approvedReturn($fields));
        $this->assertSame('awaiting_confirmation', $order->fresh()->status);

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->post(route('admin.orders.payment.confirm', $order))->assertRedirect();
        $this->actingAs($admin)->post(route('admin.orders.payment.confirm', $order))->assertStatus(422);

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('success', $order->fresh()->payment->status);
        $this->assertSame(3, $this->lilacMedium->fresh()->quantity);
        $this->assertSame(8, $this->pyjamas->fresh()->quantity);
    }

    public function test_customers_cannot_confirm_payments_or_see_other_orders(): void
    {
        $order = $this->checkout();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->post(route('admin.orders.payment.confirm', $order))->assertRedirect();
        $this->assertSame('pending_payment', $order->fresh()->status);

        $this->actingAs($stranger)->get(route('checkout.payment', $order))->assertNotFound();
        $this->actingAs($stranger)->get(route('checkout.success', ['order' => $order->id]))->assertNotFound();
    }

    public function test_without_an_application_id_the_customer_is_told_card_payments_are_off(): void
    {
        config(['iveri.application_id' => null]);
        $order = $this->checkout();

        $this->actingAs($this->customer)->get(route('checkout.payment', $order))
            ->assertRedirect(route('checkout.failed', ['order' => $order->id, 'reason' => 'unavailable']));
        $this->assertSame(0, Payment::count());
    }
}
