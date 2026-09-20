<?php

namespace Database\Factories;

use App\Enums\WholesaleStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '2557'.fake()->numerify('########'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole(User::ROLE_ADMIN));
    }

    public function staff(): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole(User::ROLE_STAFF));
    }

    public function customer(): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole(User::ROLE_CUSTOMER));
    }

    public function wholesale(WholesaleStatus $status = WholesaleStatus::Approved): static
    {
        return $this->state(fn () => [
            'company_name' => fake()->company(),
            'wholesale_status' => $status,
            'wholesale_approved_at' => $status === WholesaleStatus::Approved ? now() : null,
        ]);
    }
}
