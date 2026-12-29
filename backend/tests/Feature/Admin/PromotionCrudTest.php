<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\Promotion;
use App\Models\PromotionUsage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromotionCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_customer_cannot_access_admin_promotions(): void
    {
        $this->getJson('/api/v1/admin/promotions')->assertUnauthorized();

        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/v1/admin/promotions')
            ->assertForbidden();
    }

    public function test_admin_lists_filters_and_searches_promotions(): void
    {
        $match = Promotion::factory()->create([
            'code' => 'SUMMER20',
            'name' => 'Giảm giá mùa hè',
            'type' => 'percent',
            'is_active' => true,
        ]);
        Promotion::factory()->create([
            'code' => 'FIXED100',
            'name' => 'Giảm tiền mặt',
            'type' => 'fixed',
            'value' => 100_000,
            'is_active' => false,
        ]);

        $this->actingAsAdmin()
            ->getJson('/api/v1/admin/promotions?q=summer&type=percent&is_active=1')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $match->id)
            ->assertJsonPath('data.0.code', 'SUMMER20');
    }

    public function test_admin_creates_updates_and_toggles_promotions(): void
    {
        $created = $this->actingAsAdmin()
            ->postJson('/api/v1/admin/promotions', [
                'code' => ' sale50k ',
                'name' => 'Giảm 50K',
                'type' => 'fixed',
                'value' => 50_000,
                'min_order_amount' => 300_000,
                'max_discount_amount' => 999_999,
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', 'SALE50K')
            ->assertJsonPath('data.type', 'fixed')
            ->assertJsonPath('data.max_discount_amount', null);

        $id = $created->json('data.id');

        $this->actingAsAdmin()
            ->getJson("/api/v1/admin/promotions/{$id}")
            ->assertOk()
            ->assertJsonPath('data.code', 'SALE50K');

        $this->actingAsAdmin()
            ->putJson("/api/v1/admin/promotions/{$id}", [
                'name' => 'Giảm 15%',
                'type' => 'percent',
                'value' => 15,
                'max_discount_amount' => 200_000,
            ])
            ->assertOk()
            ->assertJsonPath('data.type', 'percent')
            ->assertJsonPath('data.max_discount_amount', 200_000);

        $this->actingAsAdmin()
            ->patchJson("/api/v1/admin/promotions/{$id}/status")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
    }

    public function test_create_promotion_validates_percent_limit_and_date_range(): void
    {
        $this->actingAsAdmin()
            ->postJson('/api/v1/admin/promotions', [
                'code' => 'BADCODE',
                'name' => 'Lỗi',
                'type' => 'percent',
                'value' => 120,
                'starts_at' => '2027-02-01 00:00:00',
                'ends_at' => '2027-01-01 00:00:00',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonValidationErrors(['value', 'ends_at']);
    }

    public function test_delete_unused_promotion_succeeds_and_used_promotion_is_blocked(): void
    {
        $unused = Promotion::factory()->create();
        $this->actingAsAdmin()
            ->deleteJson("/api/v1/admin/promotions/{$unused->id}")
            ->assertOk();
        $this->assertDatabaseMissing('promotions', ['id' => $unused->id]);

        $used = Promotion::factory()->create(['used_count' => 1]);
        $order = Order::query()->create([
            'code' => 'ORD-261229-ABCDE',
            'customer_name' => 'Nguyễn Văn A',
            'customer_email' => 'a@example.com',
            'customer_phone' => '0912345678',
            'shipping_address_line' => '12 Lê Lợi',
            'province_code' => '79',
            'province_name' => 'TP. Hồ Chí Minh',
            'ward_code' => '26740',
            'ward_name' => 'Phường Sài Gòn',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
            'subtotal' => 1_000_000,
            'discount_total' => 100_000,
            'shipping_fee' => 30_000,
            'grand_total' => 930_000,
            'promotion_id' => $used->id,
            'promotion_code' => $used->code,
        ]);
        PromotionUsage::query()->create([
            'promotion_id' => $used->id,
            'order_id' => $order->id,
            'phone' => '0912345678',
        ]);

        $this->actingAsAdmin()
            ->deleteJson("/api/v1/admin/promotions/{$used->id}")
            ->assertConflict()
            ->assertJsonPath('code', 'RESOURCE_IN_USE');

        $this->assertDatabaseHas('promotions', ['id' => $used->id]);
    }

    private function actingAsAdmin(): static
    {
        return $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']), 'sanctum');
    }
}
