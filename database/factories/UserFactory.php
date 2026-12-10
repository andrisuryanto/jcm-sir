<?php

namespace Database\Factories;

use App\Enums\SystemRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'nrp' => 'NRP'.fake()->unique()->numerify('########'),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'system_role' => SystemRole::User,
            'position_title' => fake()->jobTitle(),
            'job_title_level' => fake()->optional(0.8)->numberBetween(
                User::MIN_PROJECT_JOB_LEVEL,
                User::MAX_PROJECT_JOB_LEVEL,
            ),
            'is_active' => true,
            'must_change_password' => false,
            'last_login_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    public function systemAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'system_role' => SystemRole::Admin,
        ]);
    }

    public function seniorLeader(): static
    {
        return $this->state(fn (array $attributes) => [
            'job_title_level' => 2,
        ]);
    }

    public function mustChangePassword(): static
    {
        return $this->state(fn (array $attributes) => [
            'must_change_password' => true,
            'last_login_at' => null,
        ]);
    }

    public function neverLoggedIn(): static
    {
        return $this->state(fn (array $attributes) => [
            'last_login_at' => null,
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
