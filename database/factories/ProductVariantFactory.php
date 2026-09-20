<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    public function definition(): array
    {
        $size = fake()->randomElement([[250, '250g'], [500, '500g'], [1000, '1kg']]);

        return [
            'product_id' => Product::factory(),
            'sku' => 'GH-'.strtoupper(fake()->unique()->bothify('???-####')),
            'label' => $size[1],
            'weight_grams' => $size[0],
            // Round to the nearest 500 so prices look like real shelf prices.
            'price' => (int) (round(fake()->numberBetween(6000, 40000) / 500) * 500),
            'stock' => fake()->numberBetween(10, 100),
            'low_stock_threshold' => 5,
            'is_active' => true,
        ];
    }

    public function outOfStock(): static
    {
        return $this->state(['stock' => 0]);
    }

    public function lowStock(): static
    {
        return $this->state(['stock' => 3, 'low_stock_threshold' => 5]);
    }

    public function priced(int $price, int $stock = 50): static
    {
        return $this->state(['price' => $price, 'stock' => $stock]);
    }
}
