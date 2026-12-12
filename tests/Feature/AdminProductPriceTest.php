<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Collection;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

// Every price the storefront shows comes from the product's price in the admin
class AdminProductPriceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Product $pyjamas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_admin' => true]);
        $collection = Collection::create(['name' => 'Satin Range', 'slug' => 'satin-range']);
        $this->pyjamas = Product::create([
            'title' => 'Satin Pyjama Set', 'slug' => 'satin-pyjama-set', 'price' => 600, 'quantity' => 10,
            'is_published' => 1, 'instock' => 1, 'collection_id' => $collection->id,
        ]);
    }

    // Exactly what the admin Edit page sends (multipart POST with _method=PUT)
    private function saveFromEditPage(array $overrides = []): TestResponse
    {
        return $this->actingAs($this->admin)->post(route('admin.products.update', $this->pyjamas->id), array_merge([
            '_method' => 'PUT',
            'title' => 'Satin Pyjama Set',
            'slug' => 'satin-pyjama-set',
            'description' => 'Two-piece satin set',
            'brand_id' => '',
            'collection_id' => $this->pyjamas->collection_id,
            'price' => '650',
            'quantity' => '10',
            'is_published' => 1,
            'instock' => 1,
        ], $overrides));
    }

    public function test_the_edit_page_saves_a_new_price(): void
    {
        $this->saveFromEditPage()->assertRedirect();

        $product = $this->pyjamas->fresh();
        $this->assertEquals(650, $product->price);
        $this->assertNull($product->brand_id);
        $this->assertSame('satin-pyjama-set', $product->slug);
    }

    public function test_renaming_a_product_keeps_its_slug_when_none_is_sent(): void
    {
        $this->saveFromEditPage(['title' => 'Signature Satin Set', 'slug' => ''])->assertRedirect();

        $this->assertSame('Signature Satin Set', $this->pyjamas->fresh()->title);
        $this->assertSame('satin-pyjama-set', $this->pyjamas->fresh()->slug);
    }

    public function test_the_storefront_shows_and_charges_the_admin_price(): void
    {
        $this->saveFromEditPage(['price' => '650'])->assertRedirect();

        // Home: hero button and the product index
        $this->get(route('home'))->assertOk()->assertSee('Shop this set · M650.00')->assertDontSee('M600.00');

        // Shop listing and product page
        $listing = $this->get(route('products.index'))->assertOk()->viewData('page')['props']['products'];
        $this->assertEquals(650, collect($listing['data'] ?? $listing)->firstWhere('id', $this->pyjamas->id)['price']);
        $product = $this->get(route('products.show', $this->pyjamas->public_id))->assertOk()->viewData('page')['props']['product'];
        $this->assertEquals(650, $product['price']);

        // The order total charged at checkout
        $customer = User::factory()->create();
        CartItem::create(['user_id' => $customer->id, 'product_id' => $this->pyjamas->id, 'quantity' => 2]);
        $address = UserAddress::create([
            'type' => 'shipping', 'address' => '1 Kingsway', 'city' => 'Maseru', 'state' => 'Maseru', 'zip' => '100', 'user_id' => $customer->id,
        ]);
        $this->actingAs($customer)->post(route('checkout.process'), ['user_address_id' => $address->id])->assertRedirect();

        $order = Order::latest('id')->firstOrFail();
        $this->assertEquals(1300, $order->total);
        $this->assertEquals(650, $order->orderItems->first()->unit_price);
    }
}
