<?php

namespace Database\Factories;

use App\Enums\PromotionType;
use App\Models\Promotion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Promotion>
 */
class PromotionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('PROMO###??')),
            'name' => 'Khuyến mãi '.fake()->words(2, true),
            'description' => 'Mô tả chương trình khuyến mãi',
            'type' => PromotionType::Percent->value,
            'value' => 10,
            'min_order_amount' => 0,
            'max_discount_amount' => null,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'usage_limit' => null,
            'usage_limit_per_user' => null,
            'used_count' => 0,
            'is_active' => true,
        ];
    }
}
