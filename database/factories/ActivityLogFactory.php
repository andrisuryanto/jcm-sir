<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ActivityLog> */
class ActivityLogFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $project = Project::create([
            'code' => 'LOG'.fake()->unique()->numerify('######'),
            'name' => fake()->company(),
            'status' => ProjectStatus::Active,
            'number_format' => 'SIR/{seq}/{code}/{year}',
            'memo_number_format' => 'MEMO/{seq}/{code}/{year}',
        ]);

        return [
            'project_id' => $project->id,
            'actor_id' => User::factory(),
            'action' => 'subject.updated',
            'subject_type' => Project::class,
            'subject_id' => $project->id,
            'changes' => [
                'name' => ['from' => 'Lama', 'to' => 'Baru'],
            ],
        ];
    }
}
