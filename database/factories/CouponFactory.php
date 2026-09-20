<?php

namespace Database\Factories;

use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('SAVE-####')),
            'type' => CouponType::Percent,
            'value' => 10,
            'min_subtotal' => 0,
            'is_active' => true,
        ];
    }

    public function fixed(int $amount): static
    {
        return $this->state(['type' => CouponType::Fixed, 'value' => $amount]);
    }

    public function percent(int $percent): static
    {
        return $this->state(['type' => CouponType::Percent, 'value' => $percent]);
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subDay()]);
    }
}
