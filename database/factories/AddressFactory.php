<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'label' => 'Home',
            'recipient_name' => fake()->name(),
            'phone' => '2557'.fake()->numerify('########'),
            'line1' => fake()->streetAddress(),
            'city' => 'Dar es Salaam',
            'region' => 'Dar es Salaam',
            'country' => 'TZ',
            'is_default' => false,
        ];
    }
}
