<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Services\TokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewing_an_empty_cart_creates_nothing(): void
    {
        $this->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.items', [])
            ->assertJsonPath('data.issues', [])
            ->assertJsonPath('data.subtotal', 0)
            ->assertCookieMissing('cart_token');

        $this->assertDatabaseCount('carts', 0);
    }

    public function test_guest_adds_updates_and_removes_through_the_cookie(): void
    {
        $product = Product::factory()->create(['price' => 1_000_000, 'sale_price' => 800_000]);

        $added = $this->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'quantity' => 2])
            ->assertOk()
            ->assertJsonPath('message', 'Đã thêm vào giỏ hàng.')
            ->assertJsonPath('data.subtotal', 1_600_000)
            ->assertJsonPath('data.item_count', 2);

        $cookie = $added->getCookie('cart_token', false);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $token = $cookie->getValue();
        $this->assertDatabaseHas('carts', ['token' => $token, 'user_id' => null]);

        $this->asGuest($token)->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'quantity' => 1])
            ->assertJsonPath('data.items.0.quantity', 3);
        $this->asGuest($token)->patchJson("/api/v1/cart/items/{$product->id}", ['quantity' => 5])
            ->assertJsonPath('data.items.0.line_total', 4_000_000);
        $this->asGuest($token)->getJson('/api/v1/cart')->assertJsonPath('data.item_count', 5);
        $this->asGuest($token)->deleteJson("/api/v1/cart/items/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.items', []);
        $this->assertDatabaseCount('carts', 1);
    }

    public function test_clear_empties_the_cart_and_is_safe_without_one(): void
    {
        $item = CartItem::factory()->create();

        $this->asGuest($item->cart->token)->deleteJson('/api/v1/cart')->assertOk()->assertJsonPath('data.item_count', 0);
        $this->assertDatabaseCount('cart_items', 0);

        $this->asGuest((string) Str::uuid())->deleteJson('/api/v1/cart')->assertOk();
    }

    public function test_quantity_is_capped_by_stock_and_by_the_line_limit(): void
    {
        $scarce = Product::factory()->create(['stock' => 3]);
        $plenty = Product::factory()->create(['stock' => 100]);

        $this->postJson('/api/v1/cart/items', ['product_id' => $scarce->id, 'quantity' => 4])
            ->assertConflict()
            ->assertJsonPath('code', 'STOCK_INSUFFICIENT')
            ->assertJsonPath('details.available', 3);
        $this->assertDatabaseCount('carts', 0);

        $item = CartItem::factory()->create(['product_id' => $plenty->id, 'quantity' => 19]);
        $this->asGuest($item->cart->token)->postJson('/api/v1/cart/items', ['product_id' => $plenty->id, 'quantity' => 2])
            ->assertConflict()
            ->assertJsonPath('details.available', 20);
        $this->asGuest($item->cart->token)->patchJson("/api/v1/cart/items/{$plenty->id}", ['quantity' => 21])
            ->assertConflict();
        $this->assertSame(19, $item->refresh()->quantity);
    }

    public function test_hidden_products_and_missing_lines_return_404(): void
    {
        $hidden = Product::factory()->create(['is_active' => false]);
        $visible = Product::factory()->create();

        $this->postJson('/api/v1/cart/items', ['product_id' => $hidden->id, 'quantity' => 1])
            ->assertNotFound()
            ->assertJsonPath('code', 'NOT_FOUND');
        $this->patchJson("/api/v1/cart/items/{$visible->id}", ['quantity' => 1])->assertNotFound();
        $this->deleteJson("/api/v1/cart/items/{$visible->id}")->assertNotFound();
    }

    public function test_a_guest_cannot_reach_a_member_cart_and_unknown_tokens_are_not_adopted(): void
    {
        $member = User::factory()->create();
        $memberCart = Cart::factory()->forMember($member)->create();
        $memberCart->forceFill(['token' => (string) Str::uuid()])->save();
        CartItem::factory()->create(['cart_id' => $memberCart->id]);

        $this->asGuest($memberCart->token)->getJson('/api/v1/cart')->assertJsonPath('data.items', []);

        $unknown = (string) Str::uuid();
        $response = $this->asGuest($unknown)
            ->postJson('/api/v1/cart/items', ['product_id' => Product::factory()->create()->id, 'quantity' => 1])
            ->assertOk();
        $this->assertNotSame($unknown, $response->getCookie('cart_token', false)->getValue());
    }

    public function test_input_is_validated(): void
    {
        $this->postJson('/api/v1/cart/items', ['quantity' => 0])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonValidationErrors(['product_id', 'quantity']);
    }

    public function test_issues_are_reported_and_unbuyable_lines_are_not_charged(): void
    {
        $cart = Cart::factory()->create();
        $hidden = Product::factory()->create(['is_active' => false]);
        $soldOut = Product::factory()->create(['stock' => 0]);
        $short = Product::factory()->create(['stock' => 1, 'price' => 500_000]);

        foreach ([$hidden, $soldOut, $short] as $product) {
            CartItem::factory()->create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 2]);
        }

        $this->asGuest($cart->token)->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.issues.0.code', 'PRODUCT_UNAVAILABLE')
            ->assertJsonPath('data.issues.1.code', 'OUT_OF_STOCK')
            ->assertJsonPath('data.issues.2.code', 'QUANTITY_EXCEEDS_STOCK')
            ->assertJsonPath('data.issues.2.available', 1)
            ->assertJsonPath('data.subtotal', 1_000_000);
    }

    public function test_member_uses_their_own_cart_with_a_bearer_token(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $accessToken = app(TokenService::class)->issue($user)->accessToken;

        $this->withToken($accessToken)
            ->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'quantity' => 1])
            ->assertOk()
            ->assertCookieMissing('cart_token');

        $this->assertDatabaseHas('carts', ['user_id' => $user->id, 'token' => null]);
    }

    public function test_invalid_bearer_token_is_not_treated_as_a_guest(): void
    {
        $this->withToken('invalid')->getJson('/api/v1/cart')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'UNAUTHENTICATED');
    }

    public function test_locked_member_is_rejected(): void
    {
        $user = User::factory()->create(['status' => 'locked']);
        $accessToken = app(TokenService::class)->issue($user)->accessToken;

        $this->withToken($accessToken)->getJson('/api/v1/cart')
            ->assertForbidden()
            ->assertJsonPath('code', 'ACCOUNT_LOCKED');
    }

    public function test_login_merges_the_guest_cart_and_clears_the_cookie(): void
    {
        $user = User::factory()->create(['password' => 'Secret123']);
        $shared = Product::factory()->create(['stock' => 5]);
        $guestOnly = Product::factory()->create();
        $memberCart = Cart::factory()->forMember($user)->create();
        CartItem::factory()->create(['cart_id' => $memberCart->id, 'product_id' => $shared->id, 'quantity' => 4]);
        $guestCart = Cart::factory()->create();
        CartItem::factory()->create(['cart_id' => $guestCart->id, 'product_id' => $shared->id, 'quantity' => 3]);
        CartItem::factory()->create(['cart_id' => $guestCart->id, 'product_id' => $guestOnly->id, 'quantity' => 2]);

        $this->asGuest($guestCart->token)
            ->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'Secret123'])
            ->assertOk()
            ->assertCookieExpired('cart_token');

        $this->assertModelMissing($guestCart);
        $this->assertSame(
            [$shared->id => 5, $guestOnly->id => 2],
            $memberCart->items()->pluck('quantity', 'product_id')->all(),
        );
    }

    public function test_failed_login_keeps_the_guest_cart(): void
    {
        $user = User::factory()->create();
        $item = CartItem::factory()->create();

        $this->asGuest($item->cart->token)
            ->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertUnauthorized();

        $this->assertModelExists($item->cart);
    }

    public function test_prune_deletes_only_stale_guest_carts(): void
    {
        $stale = Cart::factory()->create(['last_activity_at' => now()->subDays(31)]);
        $recent = Cart::factory()->create(['last_activity_at' => now()->subDays(29)]);
        $member = Cart::factory()->forMember(User::factory()->create())->create(['last_activity_at' => now()->subYear()]);

        $this->artisan('carts:prune-stale')->assertSuccessful();

        $this->assertModelMissing($stale);
        $this->assertModelExists($recent);
        $this->assertModelExists($member);
    }

    /**
     * Send the next JSON request as a guest holding this cart cookie.
     */
    private function asGuest(string $token): static
    {
        Auth::forgetGuards();

        return $this->withCredentials()->withUnencryptedCookie('cart_token', $token);
    }
}
