<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Matches the team-owned users table: name, email, phone, password, role, created_at.
 *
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
            'name' => Str::limit(fake()->name(), 100, ''),
            'email' => Str::lower(fake()->unique()->safeEmail()),
            'phone' => fake()->numerify('0#########'),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Customer,
        ];
    }

    /**
     * A user with the admin role.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Admin,
        ]);
    }

    /**
     * A user with the delivery_staff role.
     */
    public function deliveryStaff(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::DeliveryStaff,
        ]);
    }

    /**
     * A user without a phone number.
     */
    public function withoutPhone(): static
    {
        return $this->state(fn (array $attributes) => [
            'phone' => null,
        ]);
    }
}
