<?php

namespace Tests\Feature;

use App\Http\Controllers\SendcloudController;
use App\Models\Category;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Free delivery is decided on the goods total AFTER every discount (partner promo code
 * and automatic product discounts), never on the original cart total.
 */
class FreeShippingAfterDiscountTest extends TestCase
{
    use RefreshDatabase;

    private const CARRIER_PRICE = 5.9;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        config(['services.sendcloud.public_key' => 'pk', 'services.sendcloud.secret_key' => 'sk']);

        Delivery::query()->updateOrCreate(['code' => 'fr'], [
            'name' => 'France',
            'price' => 5.9,
            'free_from' => 100,
            'active' => true,
        ]);

        $this->partialMock(SendcloudController::class)
            ->shouldReceive('parcel')
            ->andReturn(['dimensions' => ['length' => '10', 'width' => '10', 'height' => '10', 'unit' => 'cm'],
                'weight' => ['value' => '0.500', 'unit' => 'kg']]);

        Http::fake([
            'panel.sendcloud.sc/api/v3/shipping-options' => Http::response(['data' => [
                $this->carrierOption('home-1', 'home'),
                $this->carrierOption('express-1', 'express'),
            ]]),
        ]);
    }

    public function test_cart_above_threshold_without_discounts_has_free_delivery(): void
    {
        $product = $this->product(120);

        $response = $this->quote($product);

        $response->assertOk()->assertJsonPath('free', true);
        $this->assertSame(0.0, $this->homePrice($response));
        $this->assertSame(120.0, (float) $response->json('subtotal_after_discount'));
    }

    public function test_promo_code_that_drops_total_below_threshold_makes_delivery_paid(): void
    {
        $product = $this->product(120);
        $this->influencer('SAVE30', 30);

        // 120 € - 30 % = 84 € -> below 100 €, delivery is charged.
        $response = $this->quote($product, 'SAVE30');

        $response->assertOk()->assertJsonPath('free', false);
        $this->assertSame(self::CARRIER_PRICE, $this->homePrice($response));
        $this->assertSame(84.0, (float) $response->json('subtotal_after_discount'));
    }

    public function test_removing_the_promo_code_restores_free_delivery(): void
    {
        $product = $this->product(120);
        $this->influencer('SAVE30', 30);

        $this->quote($product, 'SAVE30')->assertJsonPath('free', false);
        $this->quote($product, '')->assertJsonPath('free', true);
        $this->quote($product, null)->assertJsonPath('free', true);
    }

    public function test_promo_code_that_keeps_total_above_threshold_keeps_delivery_free(): void
    {
        $product = $this->product(150);
        $this->influencer('SAVE30', 30);

        // 150 € - 30 % = 105 €.
        $response = $this->quote($product, 'SAVE30');

        $response->assertOk()->assertJsonPath('free', true);
        $this->assertSame(0.0, $this->homePrice($response));
    }

    public function test_total_exactly_at_threshold_after_discount_is_free(): void
    {
        $product = $this->product(200);
        $this->influencer('HALF', 50);

        $response = $this->quote($product, 'HALF');

        $response->assertOk()->assertJsonPath('free', true);
        $this->assertSame(100.0, (float) $response->json('subtotal_after_discount'));
    }

    public function test_one_cent_below_threshold_after_discount_is_paid(): void
    {
        $product = $this->product(99.99);

        $this->quote($product)->assertJsonPath('free', false);
    }

    public function test_automatic_product_discount_is_taken_into_account(): void
    {
        $product = $this->product(120, discountPercent: 30);

        // The automatic 30 % discount already brings 120 € down to 84 €.
        $response = $this->quote($product);

        $response->assertOk()->assertJsonPath('free', false);
        $this->assertSame(self::CARRIER_PRICE, $this->homePrice($response));
        $this->assertSame(84.0, (float) $response->json('subtotal_after_discount'));
    }

    public function test_automatic_discount_and_promo_code_are_both_applied(): void
    {
        // 160 € - 20 % automatic = 128 €; - 25 % promo = 96 € -> paid delivery.
        $product = $this->product(160, discountPercent: 20);
        $this->influencer('EXTRA25', 25);

        $without = $this->quote($product);
        $with = $this->quote($product, 'EXTRA25');

        $without->assertJsonPath('free', true);
        $with->assertJsonPath('free', false);
        $this->assertSame(96.0, (float) $with->json('subtotal_after_discount'));
    }

    public function test_express_delivery_is_never_free_and_unknown_promo_does_not_block_quote(): void
    {
        $product = $this->product(120);

        $response = $this->quote($product, 'DOESNOTEXIST');

        $response->assertOk()->assertJsonPath('free', true);
        $express = collect($response->json('options'))->firstWhere('type', 'express');
        $this->assertSame(self::CARRIER_PRICE, (float) $express['price']);
    }

    public function test_order_uses_the_discounted_subtotal_for_the_free_delivery_threshold(): void
    {
        $product = $this->product(120);
        $this->influencer('SAVE30', 30);

        Http::fake(['api.stripe.com/*' => Http::response([
            'id' => 'cs_test_free_shipping',
            'url' => 'https://checkout.stripe.com/c/pay/cs_test_free_shipping',
        ])]);

        $payload = fn (float $quoted): array => [
            'first_name' => 'Lou',
            'phone' => '0102030405',
            'email' => 'lou@example.com',
            'country' => 'fr',
            'zip' => '75001',
            'city' => 'Paris',
            'address' => 'Rue Test',
            'privacy' => 1,
            'shipping_option' => 'home-1',
            'shipping_contract_id' => 77,
            'shipping_quoted_price' => $quoted,
            'promo_code' => 'save30',
            'cart_items' => json_encode([[
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price' => 120,
                'options' => [],
            ]]),
        ];

        // The old (pre-discount) free quote is now stale and must be rejected.
        $this->postJson(route('checkout.store'), $payload(0.0))
            ->assertStatus(422)->assertJsonValidationErrors('shipping_option');
        $this->assertSame(0, Order::query()->count());

        // The real price after the 30 % promo is charged: 120 - 36 + 5.90 = 89.90.
        $this->postJson(route('checkout.store'), $payload(self::CARRIER_PRICE))
            ->assertOk()->assertJsonPath('redirect', 'https://checkout.stripe.com/c/pay/cs_test_free_shipping');

        $order = Order::query()->firstOrFail();
        $this->assertSame(120.0, (float) $order->subtotal);
        $this->assertSame(36.0, (float) $order->discount_amount);
        $this->assertSame(self::CARRIER_PRICE, (float) $order->delivery_cost);
        $this->assertSame(89.9, (float) $order->total_amount);
    }

    public function test_order_keeps_free_delivery_when_discounted_total_reaches_threshold(): void
    {
        $product = $this->product(150);
        $this->influencer('SAVE30', 30);

        Http::fake(['api.stripe.com/*' => Http::response([
            'id' => 'cs_test_free_shipping_2',
            'url' => 'https://checkout.stripe.com/c/pay/cs_test_free_shipping_2',
        ])]);

        $this->postJson(route('checkout.store'), [
            'first_name' => 'Lou',
            'phone' => '0102030405',
            'email' => 'lou@example.com',
            'country' => 'fr',
            'zip' => '75001',
            'city' => 'Paris',
            'address' => 'Rue Test',
            'privacy' => 1,
            'shipping_option' => 'home-1',
            'shipping_contract_id' => 77,
            'shipping_quoted_price' => 0,
            'promo_code' => 'SAVE30',
            'cart_items' => json_encode([[
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price' => 150,
                'options' => [],
            ]]),
        ])->assertOk();

        $order = Order::query()->firstOrFail();
        $this->assertSame(0.0, (float) $order->delivery_cost);
        $this->assertSame(105.0, (float) $order->total_amount);
    }

    private function quote(Product $product, ?string $promo = null)
    {
        return $this->postJson('/api/sendcloud/quote', array_filter([
            'country' => 'fr',
            'zip' => '75001',
            'city' => 'Paris',
            'promo_code' => $promo,
            'cart_items' => [[
                'product_id' => $product->id,
                'quantity' => 1,
                'options' => [],
            ]],
        ], fn (mixed $value): bool => $value !== null));
    }

    private function homePrice($response): float
    {
        return (float) collect($response->json('options'))->firstWhere('type', 'home')['price'];
    }

    private function product(float $price, int $discountPercent = 0): Product
    {
        $category = Category::query()->first() ?? Category::query()->create([
            'name' => ['fr' => 'Gels'],
            'slug' => ['fr' => 'gels'],
        ]);

        return Product::query()->create([
            'category_id' => $category->id,
            'name' => ['fr' => 'Gel'],
            'slug' => ['fr' => 'gel-'.uniqid()],
            'price' => $price,
            'discount_percent' => $discountPercent,
            'options' => [],
            'active' => true,
        ]);
    }

    private function influencer(string $code, int $percent): User
    {
        $user = User::query()->create(['name' => 'Partner '.$code, 'email' => strtolower($code).'@example.com']);
        $user->forceFill([
            'is_influencer' => true,
            'influencer_code' => $code,
            'influencer_discount' => $percent,
        ])->save();

        return $user;
    }

    private function carrierOption(string $code, string $kind): array
    {
        return [
            'code' => $code,
            'name' => ucfirst($kind),
            'contract' => ['id' => $kind === 'home' ? 77 : 78],
            'carrier' => ['code' => 'test', 'name' => 'Test'],
            'functionalities' => [
                'b2c' => true,
                'tracked' => true,
                'form_factor' => 'parcel',
                'last_mile' => 'home_delivery',
                'priority' => $kind === 'express' ? 'express' : 'standard',
                'delivery_before' => null,
            ],
            'quotes' => [[
                'price' => ['total' => ['value' => self::CARRIER_PRICE, 'currency' => 'EUR']],
                'lead_time' => 48,
                'estimated_surcharges' => [],
            ]],
            'requirements' => ['is_service_point_required' => false],
        ];
    }
}
