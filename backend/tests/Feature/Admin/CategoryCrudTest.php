<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_lists_filters_and_searches_categories(): void
    {
        $parent = Category::factory()->create(['name' => 'Laptop', 'is_featured' => true, 'is_active' => true]);
        $child = Category::factory()->create(['parent_id' => $parent->id, 'name' => 'Laptop Gaming', 'is_active' => true]);
        Category::factory()->create(['name' => 'Ẩn', 'is_active' => false]);

        $this->actingAsAdmin()
            ->getJson('/api/v1/admin/categories?parent_id=root&is_active=1')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $parent->id)
            ->assertJsonPath('data.0.children_count', 1);

        $this->actingAsAdmin()
            ->getJson("/api/v1/admin/categories?parent_id={$parent->id}&q=Gaming")
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $child->id);
    }

    public function test_admin_creates_category_and_child_with_auto_slug(): void
    {
        $parent = $this->actingAsAdmin()->postJson('/api/v1/admin/categories', [
            'name' => 'Linh kiện PC',
            'sort_order' => 1,
            'is_featured' => true,
        ]);

        $parent->assertCreated()
            ->assertJsonPath('data.slug', 'linh-kien-pc')
            ->assertJsonPath('data.is_featured', true);

        $child = $this->actingAsAdmin()->postJson('/api/v1/admin/categories', [
            'parent_id' => $parent->json('data.id'),
            'name' => 'Card đồ họa',
        ]);

        $child->assertCreated()
            ->assertJsonPath('data.parent_id', $parent->json('data.id'))
            ->assertJsonPath('data.slug', 'card-do-hoa');
    }

    public function test_cannot_create_third_level_category(): void
    {
        $root = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $root->id]);

        $this->actingAsAdmin()
            ->postJson('/api/v1/admin/categories', [
                'parent_id' => $child->id,
                'name' => 'Cấp 3',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonValidationErrors(['parent_id']);
    }

    public function test_admin_updates_category_and_blocks_invalid_parent(): void
    {
        $root = Category::factory()->create(['name' => 'Laptop']);
        $child = Category::factory()->create(['parent_id' => $root->id, 'name' => 'Ultrabook']);
        $otherRoot = Category::factory()->create(['name' => 'Màn hình']);

        $this->actingAsAdmin()
            ->putJson("/api/v1/admin/categories/{$root->id}", [
                'parent_id' => $otherRoot->id,
                'name' => 'Laptop mới',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['parent_id']);

        $this->actingAsAdmin()
            ->putJson("/api/v1/admin/categories/{$child->id}", [
                'parent_id' => $otherRoot->id,
                'name' => 'Màn hình gaming',
            ])
            ->assertOk()
            ->assertJsonPath('data.parent_id', $otherRoot->id)
            ->assertJsonPath('data.name', 'Màn hình gaming');
    }

    public function test_admin_toggles_category_status(): void
    {
        $category = Category::factory()->create(['is_active' => true]);

        $this->actingAsAdmin()
            ->patchJson("/api/v1/admin/categories/{$category->id}/status")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
    }

    public function test_delete_soft_deletes_unused_category(): void
    {
        $category = Category::factory()->create();

        $this->actingAsAdmin()
            ->deleteJson("/api/v1/admin/categories/{$category->id}")
            ->assertOk();

        $this->assertSoftDeleted($category);
    }

    public function test_delete_is_blocked_when_category_has_children_or_products(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $parent->id]);
        Product::factory()->create(['category_id' => $child->id]);

        $this->actingAsAdmin()
            ->deleteJson("/api/v1/admin/categories/{$parent->id}")
            ->assertConflict()
            ->assertJsonPath('code', 'RESOURCE_IN_USE');

        $this->actingAsAdmin()
            ->deleteJson("/api/v1/admin/categories/{$child->id}")
            ->assertConflict()
            ->assertJsonPath('code', 'RESOURCE_IN_USE');

        $this->assertNotSoftDeleted($parent);
        $this->assertNotSoftDeleted($child);
    }

    public function test_admin_lists_trashed_restores_and_force_deletes_category(): void
    {
        $category = Category::factory()->create(['name' => 'Phụ kiện']);
        $category->delete();

        $this->actingAsAdmin()
            ->getJson('/api/v1/admin/categories/trashed')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $category->id);

        $this->actingAsAdmin()
            ->patchJson("/api/v1/admin/categories/{$category->id}/restore")
            ->assertOk()
            ->assertJsonPath('data.id', $category->id);
        $this->assertNotSoftDeleted($category);

        $category->delete();
        $this->actingAsAdmin()
            ->deleteJson("/api/v1/admin/categories/{$category->id}/force")
            ->assertOk();
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_restore_child_category_is_blocked_when_parent_is_deleted(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $parent->id]);
        $child->delete();
        $parent->delete();

        $this->actingAsAdmin()
            ->patchJson("/api/v1/admin/categories/{$child->id}/restore")
            ->assertConflict()
            ->assertJsonPath('code', 'PARENT_DELETED');

        $this->assertSoftDeleted($child);
    }

    public function test_force_delete_is_blocked_when_trashed_category_has_trashed_product(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);
        $product->delete();
        $category->delete();

        $this->actingAsAdmin()
            ->deleteJson("/api/v1/admin/categories/{$category->id}/force")
            ->assertConflict()
            ->assertJsonPath('code', 'RESOURCE_IN_USE');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    private function actingAsAdmin(): static
    {
        return $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']), 'sanctum');
    }
}
