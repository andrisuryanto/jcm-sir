<?php

namespace Database\Factories;

use App\Enums\InspectionStatus;
use App\Enums\MemoStatus;
use App\Enums\ProjectStatus;
use App\Models\Inspection;
use App\Models\InspectionCategory;
use App\Models\Memo;
use App\Models\MemoAspect;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Memo> */
class MemoFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $project = Project::create([
            'code' => 'M'.fake()->unique()->numerify('######'),
            'name' => fake()->company(),
            'status' => ProjectStatus::Active,
            'number_format' => 'SIR/{seq}/{code}/{year}',
            'memo_number_format' => 'MEMO/{seq}/{code}/{year}',
        ]);

        $category = InspectionCategory::create([
            'project_id' => $project->id,
            'name' => fake()->word(),
        ]);

        $aspect = MemoAspect::create([
            'project_id' => $project->id,
            'name' => fake()->word(),
        ]);

        $creator = User::factory()->create();
        $umumGroup = $project->inspectionGroups()->where('name', 'Umum')->firstOrFail();

        $inspection = Inspection::create([
            'project_id' => $project->id,
            'document_number' => 'SIR/001/'.$project->code.'/'.now()->year,
            'category_id' => $category->id,
            'group_id' => $umumGroup->id,
            'created_by' => $creator->id,
            'inspector_name' => $creator->name,
            'inspected_at' => now(),
            'work_area' => fake()->city(),
            'description' => fake()->sentence(),
            'status' => InspectionStatus::Open,
        ]);

        return [
            'project_id' => $project->id,
            'inspection_id' => $inspection->id,
            'document_number' => 'MEMO/001/'.$project->code.'/'.now()->year,
            'aspect_id' => $aspect->id,
            'created_by' => $creator->id,
            'issuer_name' => $creator->name,
            'issuer_position' => $creator->position_title,
            'addressee' => fake()->company(),
            'attention_to' => fake()->name(),
            'work_name' => fake()->sentence(3),
            'work_area' => $inspection->work_area,
            'body' => $inspection->description,
            'instruction' => fake()->sentence(),
            'cc' => ['Owner', 'PM'],
            'deadline_days' => 3,
            'issued_at' => now()->toDateString(),
            'status' => MemoStatus::Open,
        ];
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => MemoStatus::Closed,
            'received_at' => now()->toDateString(),
            'closed_at' => now(),
            'closing_note' => fake()->sentence(),
        ]);
    }
}
