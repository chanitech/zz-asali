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
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => ucfirst(fake()->unique()->words(3, true)).' Honey',
            'short_description' => fake()->sentence(12),
            'description' => '<p>'.fake()->paragraph().'</p>',
            'origin' => fake()->randomElement(['Tabora', 'Singida', 'Kigoma', 'Morogoro']),
            'is_active' => true,
            'is_featured' => false,
            'is_wholesale_only' => false,
        ];
    }

    public function featured(): static
    {
        return $this->state(['is_featured' => true]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function wholesaleOnly(): static
    {
        return $this->state(['is_wholesale_only' => true]);
    }
}
