<?php

namespace Tests\Feature;

use App\Enums\InspectionStatus;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Models\ActivityLog;
use App\Models\Inspection;
use App\Models\InspectionCategory;
use App\Models\InspectionGroup;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InspectionGroupSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_project_creates_default_umum_group(): void
    {
        $project = $this->project('GRP001');

        $group = $project->inspectionGroups()->where('name', 'Umum')->firstOrFail();

        $this->assertTrue($group->is_default);
        $this->assertTrue($group->is_active);
        $this->assertSame(1, $project->inspectionGroups()->count());
    }

    public function test_group_membership_and_inspection_relations_work(): void
    {
        $project = $this->project('GRP002');
        $group = $project->inspectionGroups()->where('name', 'Umum')->firstOrFail();
        $user = User::factory()->create(['nrp' => 'NRPGRP002']);

        $project->users()->attach($user->id, [
            'role' => ProjectRole::Inspector->value,
            'position_title' => 'Inspector',
        ]);
        $group->users()->attach($user->id);

        $category = InspectionCategory::create([
            'project_id' => $project->id,
            'name' => 'Struktur',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $inspection = Inspection::create([
            'project_id' => $project->id,
            'document_number' => 'SIR/001/GRP002/2026',
            'category_id' => $category->id,
            'group_id' => $group->id,
            'created_by' => $user->id,
            'inspector_name' => $user->name,
            'inspected_at' => now(),
            'work_area' => 'Lantai 1',
            'description' => 'Temuan uji.',
            'status' => InspectionStatus::Open->value,
            'updated_by' => $user->id,
        ]);

        $this->assertTrue($group->fresh()->users->contains($user));
        $this->assertTrue($user->fresh()->inspectionGroups->contains($group));
        $this->assertTrue($inspection->group->is($group));
        $this->assertTrue($inspection->updater->is($user));
    }

    public function test_activity_log_stores_changes_and_subject_relation(): void
    {
        $project = $this->project('GRP003');
        $group = $project->inspectionGroups()->where('name', 'Umum')->firstOrFail();
        $user = User::factory()->create(['nrp' => 'NRPGRP003']);
        $changes = [
            'name' => ['from' => 'Lama', 'to' => 'Baru'],
            'is_active' => ['from' => true, 'to' => false],
        ];

        $log = ActivityLog::create([
            'project_id' => $project->id,
            'actor_id' => $user->id,
            'action' => 'group.updated',
            'subject_type' => InspectionGroup::class,
            'subject_id' => $group->id,
            'changes' => $changes,
        ]);

        $this->assertTrue($log->subject->is($group));
        $this->assertSame($changes, $log->changes);
        $this->assertTrue($log->actor->is($user));
    }

    private function project(string $code): Project
    {
        return Project::create([
            'code' => $code,
            'name' => 'Proyek '.$code,
            'status' => ProjectStatus::Active,
            'number_format' => 'SIR/{seq}/{code}/{year}',
            'memo_number_format' => 'MEMO/{seq}/{code}/{year}',
        ]);
    }
}
