<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Mail\OrderPlaced;
use App\Mail\OrderStatusChanged;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Setting;
use App\Models\User;
use App\Services\TokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CheckoutAndPromotionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_validate_promotion_preview_handles_percent_cap_fixed_and_error_cases(): void
    {
        $this->postJson('/api/v1/promotions/validate', ['code' => 'ANY'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'CART_EMPTY');

        $product = Product::factory()->create(['price' => 2_000_000, 'stock' => 10]);
        $cart = Cart::factory()->create();
        CartItem::factory()->create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 2]);

        $percentPromo = Promotion::factory()->create([
            'code' => 'SALE20',
            'type' => 'percent',
            'value' => 20,
            'max_discount_amount' => 500_000,
        ]);

        // Subtotal = 4,000,000 -> 20% = 800,000 capped to 500,000 -> after discount 3,500,000 < 5,000,000 -> shipping 30,000
        $this->asGuest($cart->token)
            ->postJson('/api/v1/promotions/validate', ['code' => ' sale20 '])
            ->assertOk()
            ->assertJsonPath('data.code', $percentPromo->code)
            ->assertJsonPath('data.subtotal', 4_000_000)
            ->assertJsonPath('data.discount_total', 500_000)
            ->assertJsonPath('data.shipping_fee', 30_000)
            ->assertJsonPath('data.grand_total', 3_530_000);

        $fixedPromo = Promotion::factory()->create([
            'code' => 'BIGFIXED',
            'type' => 'fixed',
            'value' => 10_000_000,
        ]);
        $this->asGuest($cart->token)
            ->postJson('/api/v1/promotions/validate', ['code' => $fixedPromo->code])
            ->assertOk()
            ->assertJsonPath('data.discount_total', 4_000_000)
            ->assertJsonPath('data.grand_total', 30_000);

        $this->asGuest($cart->token)->postJson('/api/v1/promotions/validate', ['code' => 'MISSING'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'PROMO_NOT_FOUND');

        $inactive = Promotion::factory()->create(['is_active' => false]);
        $this->asGuest($cart->token)->postJson('/api/v1/promotions/validate', ['code' => $inactive->code])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'PROMO_INACTIVE');

        $future = Promotion::factory()->create(['starts_at' => now()->addDay()]);
        $this->asGuest($cart->token)->postJson('/api/v1/promotions/validate', ['code' => $future->code])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'PROMO_NOT_STARTED');

        $expired = Promotion::factory()->create(['ends_at' => now()->subMinute()]);
        $this->asGuest($cart->token)->postJson('/api/v1/promotions/validate', ['code' => $expired->code])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'PROMO_EXPIRED');

        $minOrder = Promotion::factory()->create(['min_order_amount' => 5_000_000]);
        $this->asGuest($cart->token)->postJson('/api/v1/promotions/validate', ['code' => $minOrder->code])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'PROMO_MIN_ORDER');

        $exhausted = Promotion::factory()->create(['usage_limit' => 2, 'used_count' => 2]);
        $this->asGuest($cart->token)->postJson('/api/v1/promotions/validate', ['code' => $exhausted->code])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'PROMO_USAGE_LIMIT');
    }

    public function test_member_places_cod_order_ignores_tampered_totals_and_updates_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 3_000_000, 'sale_price' => 2_500_000, 'stock' => 5]);
        $cart = Cart::factory()->forMember($user)->create();
        CartItem::factory()->create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 2]);

        $promotion = Promotion::factory()->create([
            'code' => 'GIAM200K',
            'type' => 'fixed',
            'value' => 200_000,
            'min_order_amount' => 1_000_000,
            'usage_limit_per_user' => 1,
        ]);

        // Subtotal = 5,000,000; discount = 200,000 -> after discount = 4,800,000 (< 5,000,000) -> shipping = 30,000 -> grand_total = 4,830,000
        $token = app(TokenService::class)->issue($user)->accessToken;
        $response = $this->withToken($token)
            ->postJson('/api/v1/orders', [
                'customer_name' => 'Trần Minh Quân',
                'customer_email' => 'Quan@Example.com ',
                'customer_phone' => '+84 912 345 678',
                'province_code' => '79',
                'province_name' => 'TP. Hồ Chí Minh',
                'ward_code' => '26740',
                'ward_name' => 'Phường Sài Gòn',
                'shipping_address_line' => '123 Nguyễn Huệ',
                'note' => 'Giao giờ hành chính',
                'payment_method' => 'cod',
                'promotion_code' => 'giam200k',
                // Tampered values must be ignored by the server:
                'subtotal' => 1,
                'shipping_fee' => 0,
                'grand_total' => 1,
            ])
            ->assertCreated()
            ->assertJsonPath('data.order.customer_email', 'quan@example.com')
            ->assertJsonPath('data.order.customer_phone', '0912345678')
            ->assertJsonPath('data.order.order_status', 'pending')
            ->assertJsonPath('data.order.payment_status', 'unpaid')
            ->assertJsonPath('data.order.subtotal', 5_000_000)
            ->assertJsonPath('data.order.discount_total', 200_000)
            ->assertJsonPath('data.order.shipping_fee', 30_000)
            ->assertJsonPath('data.order.grand_total', 4_830_000)
            ->assertJsonPath('data.order.promotion_code', 'GIAM200K')
            ->assertJsonPath('data.payment_instructions', null);

        $orderCode = $response->json('data.order.code');
        $orderId = $response->json('data.order.id');
        $this->assertMatchesRegularExpression('/^ORD-\d{6}-[A-Z0-9]{5}$/', $orderCode);

        $this->assertSame(3, $product->refresh()->stock);
        $this->assertSame(1, $promotion->refresh()->used_count);
        $this->assertDatabaseHas('promotion_usages', [
            'promotion_id' => $promotion->id,
            'order_id' => $orderId,
            'user_id' => $user->id,
            'phone' => '0912345678',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => StockMovementType::Sale->value,
            'quantity_change' => -2,
            'stock_after' => 3,
            'reference_type' => Order::class,
            'reference_id' => $orderId,
        ]);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $orderId,
            'from_status' => null,
            'to_status' => OrderStatus::Pending->value,
        ]);
        $this->assertDatabaseCount('cart_items', 0);

        Mail::assertQueued(OrderPlaced::class, fn (OrderPlaced $mail): bool => $mail->hasTo('quan@example.com'));
    }

    public function test_guest_bank_transfer_checkout_free_shipping_vietqr_and_lookup(): void
    {
        Setting::query()->insert([
            ['key' => 'bank_code', 'value' => 'VCB'],
            ['key' => 'bank_account_number', 'value' => '0123456789'],
            ['key' => 'bank_account_name', 'value' => 'CONG TY TECHSTORE'],
        ]);

        $product = Product::factory()->create(['price' => 6_000_000, 'stock' => 4]);
        $cart = Cart::factory()->create();
        CartItem::factory()->create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 1]);

        $promo = Promotion::factory()->create([
            'code' => 'ONCEONLY',
            'type' => 'fixed',
            'value' => 500_000,
            'usage_limit_per_user' => 1,
        ]);

        $response = $this->asGuest($cart->token)
            ->postJson('/api/v1/orders', [
                'customer_name' => 'Lê Hoàng Nam',
                'customer_email' => 'nam@example.com',
                'customer_phone' => '0987654321',
                'province_code' => '01',
                'province_name' => 'Hà Nội',
                'ward_code' => '00001',
                'ward_name' => 'Phường Phúc Xá',
                'shipping_address_line' => '15 Phan Đình Phùng',
                'payment_method' => 'bank_transfer',
                'promotion_code' => 'ONCEONLY',
            ])
            ->assertCreated()
            ->assertJsonPath('data.order.shipping_fee', 0)
            ->assertJsonPath('data.order.grand_total', 5_500_000)
            ->assertJsonPath('data.payment_instructions.bank_code', 'VCB')
            ->assertJsonPath('data.payment_instructions.bank_account_number', '0123456789')
            ->assertJsonPath('data.payment_instructions.amount', 5_500_000);

        $orderCode = $response->json('data.order.code');
        $qrUrl = $response->json('data.payment_instructions.qr_url');
        $this->assertStringStartsWith('https://img.vietqr.io/image/VCB-0123456789-compact2.png?', $qrUrl);
        $this->assertStringContainsString("addInfo={$orderCode}", $qrUrl);

        // Guest order lookup by code + phone
        $this->postJson('/api/v1/orders/lookup', [
            'code' => strtolower($orderCode),
            'phone' => '+84 987 654 321',
        ])
            ->assertOk()
            ->assertJsonPath('data.code', $orderCode)
            ->assertJsonPath('data.payment_instructions.transfer_content', $orderCode);

        $this->postJson('/api/v1/orders/lookup', [
            'code' => $orderCode,
            'phone' => '0900000000',
        ])
            ->assertNotFound()
            ->assertJsonPath('code', 'NOT_FOUND');

        // Same guest phone cannot reuse a per-user limited promotion
        CartItem::factory()->create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 1]);
        $this->asGuest($cart->token)
            ->postJson('/api/v1/orders', [
                'customer_name' => 'Lê Hoàng Nam',
                'customer_email' => 'nam@example.com',
                'customer_phone' => '+84 987 654 321',
                'province_code' => '01',
                'province_name' => 'Hà Nội',
                'ward_code' => '00001',
                'ward_name' => 'Phường Phúc Xá',
                'shipping_address_line' => '15 Phan Đình Phùng',
                'payment_method' => 'cod',
                'promotion_code' => $promo->code,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'PROMO_USAGE_LIMIT');
    }

    public function test_checkout_rolls_back_when_stock_insufficient_or_cart_empty(): void
    {
        $this->postJson('/api/v1/orders', [
            'customer_name' => 'Khách',
            'customer_email' => 'a@example.com',
            'customer_phone' => '0912345678',
            'province_code' => '79',
            'province_name' => 'TP. HCM',
            'ward_code' => '26740',
            'ward_name' => 'Phường Sài Gòn',
            'shipping_address_line' => '12 Lê Lợi',
            'payment_method' => 'cod',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'CART_EMPTY');

        $product = Product::factory()->create(['stock' => 1]);
        $cart = Cart::factory()->create();
        CartItem::factory()->create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 3]);
        $promo = Promotion::factory()->create(['code' => 'KEEPME']);

        $this->asGuest($cart->token)
            ->postJson('/api/v1/orders', [
                'customer_name' => 'Khách',
                'customer_email' => 'a@example.com',
                'customer_phone' => '0912345678',
                'province_code' => '79',
                'province_name' => 'TP. HCM',
                'ward_code' => '26740',
                'ward_name' => 'Phường Sài Gòn',
                'shipping_address_line' => '12 Lê Lợi',
                'payment_method' => 'cod',
                'promotion_code' => 'KEEPME',
            ])
            ->assertConflict()
            ->assertJsonPath('code', 'STOCK_INSUFFICIENT')
            ->assertJsonPath('details.items.0.product_id', $product->id)
            ->assertJsonPath('details.items.0.available', 1);

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, $product->refresh()->stock);
        $this->assertSame(0, $promo->refresh()->used_count);
        Mail::assertNothingQueued();
    }

    public function test_member_views_and_cancels_pending_order_restoring_stock_and_promotion(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5, 'price' => 2_000_000]);
        $promo = Promotion::factory()->create(['code' => 'REUSEME', 'type' => 'fixed', 'value' => 100_000]);

        $cart = Cart::factory()->forMember($owner)->create();
        CartItem::factory()->create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 2]);

        $ownerToken = app(TokenService::class)->issue($owner)->accessToken;
        $placed = $this->withToken($ownerToken)
            ->postJson('/api/v1/orders', [
                'customer_name' => 'Owner',
                'customer_email' => $owner->email,
                'customer_phone' => '0912345678',
                'province_code' => '79',
                'province_name' => 'TP. HCM',
                'ward_code' => '26740',
                'ward_name' => 'Phường Sài Gòn',
                'shipping_address_line' => '12 Lê Lợi',
                'payment_method' => 'cod',
                'promotion_code' => 'REUSEME',
            ])
            ->assertCreated();

        $code = $placed->json('data.order.code');
        $this->assertSame(3, $product->refresh()->stock);
        $this->assertSame(1, $promo->refresh()->used_count);

        $this->withToken($ownerToken)->getJson('/api/v1/me/orders')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.code', $code);

        $strangerToken = app(TokenService::class)->issue($stranger)->accessToken;
        $this->asMember($strangerToken)->getJson("/api/v1/me/orders/{$code}")->assertNotFound();
        $this->asMember($strangerToken)->postJson("/api/v1/me/orders/{$code}/cancel")->assertNotFound();

        $this->asMember($ownerToken)
            ->postJson("/api/v1/me/orders/{$code}/cancel", ['reason' => 'Đặt nhầm sản phẩm'])
            ->assertOk()
            ->assertJsonPath('data.order_status', 'cancelled')
            ->assertJsonPath('data.cancel_reason', 'Đặt nhầm sản phẩm');

        $this->assertSame(5, $product->refresh()->stock);
        $this->assertSame(0, $promo->refresh()->used_count);
        $this->assertDatabaseCount('promotion_usages', 0);
        Mail::assertQueued(OrderStatusChanged::class);

        // Cancelling again must not restore stock twice
        $this->asMember($ownerToken)
            ->postJson("/api/v1/me/orders/{$code}/cancel")
            ->assertConflict()
            ->assertJsonPath('code', 'ORDER_NOT_CANCELLABLE');
        $this->assertSame(5, $product->refresh()->stock);
    }

    private function asMember(string $token): static
    {
        Auth::forgetGuards();

        return $this->withToken($token);
    }

    private function asGuest(string $token): static
    {
        Auth::forgetGuards();

        return $this->withCredentials()->withUnencryptedCookie('cart_token', $token);
    }
}
