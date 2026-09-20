<?php

namespace Database\Factories;

use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShippingZone>
 */
class ShippingZoneFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->city(),
            'regions' => null,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    /** A zone that covers only the named regions. */
    public function covering(string ...$regions): static
    {
        return $this->state(['regions' => $regions]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /** Adds one delivery method to the zone. Call it again for more. */
    public function withMethod(string $name = 'Standard delivery', int $rate = 5000, ?int $freeOver = null): static
    {
        return $this->has(ShippingMethod::factory()->state([
            'name' => $name,
            'rate' => $rate,
            'free_over' => $freeOver,
        ]), 'methods');
    }
}
