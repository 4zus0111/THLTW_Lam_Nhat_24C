<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductSoftDeleteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']), 'sanctum');
    }

    public function test_trashed_lists_only_soft_deleted_products(): void
    {
        Product::factory()->create();
        $trashed = Product::factory()->create();
        $trashed->delete();
        $trashed->category->delete();

        $this->getJson('/api/v1/admin/products/trashed')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $trashed->id)
            ->assertJsonPath('data.0.category.id', $trashed->category_id)
            ->assertJsonStructure(['data' => [['deleted_at']]]);
    }

    public function test_restore_brings_product_back(): void
    {
        $product = Product::factory()->create();
        $product->delete();

        $this->patchJson("/api/v1/admin/products/{$product->id}/restore")
            ->assertOk()
            ->assertJsonMissingPath('data.deleted_at');

        $this->assertNotSoftDeleted($product);
    }

    public function test_restore_is_blocked_when_category_or_brand_is_deleted(): void
    {
        $first = Product::factory()->create();
        $first->delete();
        $first->category->delete();

        $brand = Brand::factory()->create();
        $second = Product::factory()->create(['brand_id' => $brand->id]);
        $second->delete();
        $brand->delete();

        foreach ([$first, $second] as $product) {
            $this->patchJson("/api/v1/admin/products/{$product->id}/restore")
                ->assertConflict()
                ->assertJsonPath('code', 'PARENT_DELETED');
            $this->assertSoftDeleted($product);
        }
    }

    public function test_force_delete_removes_trashed_product_and_images(): void
    {
        $product = Product::factory()->create();
        $product->images()->create(['path' => 'uploads/a.webp']);
        $product->delete();

        $this->deleteJson("/api/v1/admin/products/{$product->id}/force")->assertOk();

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseMissing('product_images', ['product_id' => $product->id]);
    }

    public function test_force_delete_is_blocked_when_product_has_stock_history(): void
    {
        $product = Product::factory()->create();
        StockMovement::query()->create([
            'product_id' => $product->id,
            'type' => 'import',
            'quantity_change' => 1,
            'stock_after' => 1,
        ]);
        $product->delete();

        $this->deleteJson("/api/v1/admin/products/{$product->id}/force")
            ->assertConflict()
            ->assertJsonPath('code', 'RESOURCE_IN_USE');

        $this->assertSoftDeleted($product);
    }

    public function test_restore_and_force_delete_return_404_for_active_product(): void
    {
        $product = Product::factory()->create();

        $this->patchJson("/api/v1/admin/products/{$product->id}/restore")->assertNotFound();
        $this->deleteJson("/api/v1/admin/products/{$product->id}/force")->assertNotFound();
        $this->assertNotSoftDeleted($product);
    }
}
