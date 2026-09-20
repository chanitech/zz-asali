<?php

namespace Database\Factories;

use App\Models\Cart;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Cart>
 */
class CartFactory extends Factory
{
    /** A guest cart, found by its cookie token. */
    public function definition(): array
    {
        return ['user_id' => null, 'token' => Str::random(40)];
    }

    public function forUser(User $user): static
    {
        return $this->state(['user_id' => $user->id, 'token' => null]);
    }
}
