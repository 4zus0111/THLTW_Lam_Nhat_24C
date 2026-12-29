<?php

namespace Tests\Feature\Admin;

use App\Models\Brand;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_lists_filters_and_searches_brands(): void
    {
        $asus = Brand::factory()->create(['name' => 'ASUS Việt Nam', 'is_active' => true]);
        Brand::factory()->create(['name' => 'Logitech', 'is_active' => false]);
        Product::factory()->create(['brand_id' => $asus->id]);

        $this->actingAsAdmin()
            ->getJson('/api/v1/admin/brands?q=ASUS&is_active=1')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $asus->id)
            ->assertJsonPath('data.0.products_count', 1);
    }

    public function test_admin_creates_brand_with_auto_unique_slug(): void
    {
        $first = $this->actingAsAdmin()->postJson('/api/v1/admin/brands', [
            'name' => 'Thương hiệu Đỉnh',
            'logo' => 'uploads/brands/logo.webp',
            'description' => 'Mô tả thương hiệu',
        ]);

        $first->assertCreated()
            ->assertJsonPath('data.slug', 'thuong-hieu-dinh')
            ->assertJsonPath('data.logo', 'uploads/brands/logo.webp');

        $second = $this->actingAsAdmin()->postJson('/api/v1/admin/brands', [
            'name' => 'Thương hiệu Đỉnh',
        ]);

        $second->assertCreated()
            ->assertJsonPath('data.slug', 'thuong-hieu-dinh-2');
    }

    public function test_create_brand_returns_validation_envelope(): void
    {
        $this->actingAsAdmin()
            ->postJson('/api/v1/admin/brands', [])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonValidationErrors(['name']);
    }

    public function test_admin_shows_and_updates_brand(): void
    {
        $brand = Brand::factory()->create(['name' => 'Acer', 'slug' => 'acer']);

        $this->actingAsAdmin()
            ->getJson("/api/v1/admin/brands/{$brand->id}")
            ->assertOk()
            ->assertJsonPath('data.slug', 'acer');

        $this->actingAsAdmin()
            ->putJson("/api/v1/admin/brands/{$brand->id}", [
                'name' => 'Acer Gaming',
                'description' => 'Chuyên laptop gaming',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Acer Gaming')
            ->assertJsonPath('data.slug', 'acer');
    }

    public function test_admin_toggles_brand_status(): void
    {
        $brand = Brand::factory()->create(['is_active' => true]);

        $this->actingAsAdmin()
            ->patchJson("/api/v1/admin/brands/{$brand->id}/status")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
    }

    public function test_delete_soft_deletes_unused_brand(): void
    {
        $brand = Brand::factory()->create();

        $this->actingAsAdmin()
            ->deleteJson("/api/v1/admin/brands/{$brand->id}")
            ->assertOk();

        $this->assertSoftDeleted($brand);
    }

    public function test_delete_is_blocked_when_brand_has_products(): void
    {
        $brand = Brand::factory()->create();
        Product::factory()->create(['brand_id' => $brand->id]);

        $this->actingAsAdmin()
            ->deleteJson("/api/v1/admin/brands/{$brand->id}")
            ->assertConflict()
            ->assertJsonPath('code', 'RESOURCE_IN_USE');

        $this->assertNotSoftDeleted($brand);
    }

    public function test_admin_lists_trashed_restores_and_force_deletes_brand(): void
    {
        $brand = Brand::factory()->create(['name' => 'Razer']);
        $brand->delete();

        $this->actingAsAdmin()
            ->getJson('/api/v1/admin/brands/trashed')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $brand->id);

        $this->actingAsAdmin()
            ->patchJson("/api/v1/admin/brands/{$brand->id}/restore")
            ->assertOk()
            ->assertJsonPath('data.id', $brand->id);
        $this->assertNotSoftDeleted($brand);

        $brand->delete();
        $this->actingAsAdmin()
            ->deleteJson("/api/v1/admin/brands/{$brand->id}/force")
            ->assertOk();
        $this->assertDatabaseMissing('brands', ['id' => $brand->id]);
    }

    public function test_force_delete_is_blocked_when_trashed_brand_has_trashed_product(): void
    {
        $brand = Brand::factory()->create();
        $product = Product::factory()->create(['brand_id' => $brand->id]);
        $product->delete();
        $brand->delete();

        $this->actingAsAdmin()
            ->deleteJson("/api/v1/admin/brands/{$brand->id}/force")
            ->assertConflict()
            ->assertJsonPath('code', 'RESOURCE_IN_USE');

        $this->assertDatabaseHas('brands', ['id' => $brand->id]);
    }

    private function actingAsAdmin(): static
    {
        return $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']), 'sanctum');
    }
}
