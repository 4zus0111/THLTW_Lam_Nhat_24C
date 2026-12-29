<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_customer_cannot_access_admin_products(): void
    {
        $this->getJson('/api/v1/admin/products')->assertUnauthorized();

        $this->actingAs(User::factory()->create(['role' => 'customer']), 'sanctum')
            ->getJson('/api/v1/admin/products')
            ->assertForbidden();
    }

    public function test_admin_creates_product_with_slug_primary_image_and_stock_movement(): void
    {
        $category = Category::factory()->create();

        $response = $this->actingAsAdmin()->postJson('/api/v1/admin/products', [
            'category_id' => $category->id,
            'name' => 'Chuột không dây',
            'sku' => 'MOUSE-01',
            'price' => 500_000,
            'stock' => 7,
            'images' => [['path' => 'uploads/a.webp'], ['path' => 'uploads/b.webp']],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.slug', 'chuot-khong-day')
            ->assertJsonPath('data.stock', 7)
            ->assertJsonPath('data.primary_image.path', 'uploads/a.webp');
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $response->json('data.id'),
            'type' => 'import',
            'quantity_change' => 7,
            'stock_after' => 7,
        ]);
    }

    public function test_create_returns_validation_envelope(): void
    {
        $this->actingAsAdmin()->postJson('/api/v1/admin/products', [])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonValidationErrors(['category_id', 'name', 'sku', 'price']);
    }

    public function test_update_ignores_stock(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $this->actingAsAdmin()->putJson("/api/v1/admin/products/{$product->id}", [
            'category_id' => $product->category_id,
            'name' => 'Tên mới',
            'sku' => $product->sku,
            'price' => 900_000,
            'stock' => 999,
        ])->assertOk()->assertJsonPath('data.stock', 10);
    }

    public function test_admin_lists_and_toggles_hidden_products(): void
    {
        $product = Product::factory()->create(['is_active' => true]);

        $this->actingAsAdmin()->patchJson("/api/v1/admin/products/{$product->id}/status")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
        $this->getJson('/api/v1/admin/products?is_active=0')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
    }

    public function test_delete_soft_deletes_unused_product(): void
    {
        $product = Product::factory()->create();

        $this->actingAsAdmin()->deleteJson("/api/v1/admin/products/{$product->id}")->assertOk();

        $this->assertSoftDeleted($product);
    }

    public function test_delete_is_blocked_when_product_is_in_an_order(): void
    {
        $product = Product::factory()->create();
        $orderId = DB::table('orders')->insertGetId([
            'code' => 'ORD-TEST',
            'customer_name' => 'A',
            'customer_email' => 'a@example.com',
            'customer_phone' => '0900000000',
            'shipping_address_line' => '1 Street',
            'province_code' => '1',
            'province_name' => 'P',
            'ward_code' => '1',
            'ward_name' => 'W',
            'payment_method' => 'cod',
            'subtotal' => 1,
            'grand_total' => 1,
        ]);
        DB::table('order_items')->insert([
            'order_id' => $orderId,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'unit_price' => 1,
            'quantity' => 1,
            'line_total' => 1,
        ]);

        $this->actingAsAdmin()->deleteJson("/api/v1/admin/products/{$product->id}")
            ->assertConflict()
            ->assertJsonPath('code', 'RESOURCE_IN_USE');
        $this->assertNotSoftDeleted($product);
    }

    private function actingAsAdmin(): static
    {
        return $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']), 'sanctum');
    }
}
