<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Models\InspectionGroup;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InspectionGroup> */
class InspectionGroupFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'project_id' => Project::create([
                'code' => 'GRP'.fake()->unique()->numerify('######'),
                'name' => fake()->company(),
                'status' => ProjectStatus::Active,
                'number_format' => 'SIR/{seq}/{code}/{year}',
                'memo_number_format' => 'MEMO/{seq}/{code}/{year}',
            ])->id,
            'name' => 'Kelompok '.fake()->unique()->numberBetween(1, 100000),
            'description' => fake()->optional()->sentence(),
            'is_default' => false,
            'is_active' => true,
        ];
    }

    public function default(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Umum',
            'description' => 'Kelompok default untuk seluruh personel proyek.',
            'is_default' => true,
        ]);
    }
}
