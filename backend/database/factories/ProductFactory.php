<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'sku' => fake()->unique()->bothify('SKU-#####'),
            'price' => 1_000_000,
            'stock' => 10,
            'is_active' => true,
        ];
    }
}
