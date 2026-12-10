<?php

namespace Database\Factories;

use App\Enums\ProjectActivationRequestStatus;
use App\Models\ProjectActivationRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProjectActivationRequest> */
class ProjectActivationRequestFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'project_code' => fake()->unique()->numerify('###'),
            'requester_nrp' => 'NRP'.fake()->unique()->numerify('########'),
            'requester_name' => fake()->name(),
            'status' => ProjectActivationRequestStatus::Pending,
        ];
    }

    public function processed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ProjectActivationRequestStatus::Processed,
            'processed_at' => now(),
            'processed_by' => User::factory()->systemAdmin(),
        ]);
    }
}
