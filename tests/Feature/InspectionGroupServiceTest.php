<?php

namespace Tests\Feature;

use App\Enums\InspectionStatus;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\SystemRole;
use App\Models\Inspection;
use App\Models\InspectionCategory;
use App\Models\InspectionGroup;
use App\Models\Project;
use App\Models\User;
use App\Services\InspectionGroupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InspectionGroupServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_groups_for_and_default_group_follow_membership_and_coordinator_role(): void
    {
        $project = $this->project('SVC001');
        $umum = $this->defaultGroup($project);
        $struktur = $this->group($project, 'Struktur');
        $inspector = $this->member($project, 'NRPSVCINS', ProjectRole::Inspector);
        $coordinator = $this->member($project, 'NRPSVCCOORD', ProjectRole::Coordinator);
        $struktur->users()->attach($inspector);

        /** @var InspectionGroupService $groups */
        $groups = app(InspectionGroupService::class);

        $this->assertSame([$struktur->id], $groups->groupsFor($inspector, $project)->modelKeys());
        $this->assertSame($struktur->id, $groups->defaultGroupFor($inspector, $project)?->id);
        $this->assertSame([$umum->id, $struktur->id], $groups->groupsFor($coordinator, $project)->modelKeys());
        $this->assertSame($umum->id, $groups->defaultGroupFor($coordinator, $project)?->id);
    }

    public function test_can_manage_allows_creator_group_member_and_coordinator(): void
    {
        $project = $this->project('SVC002');
        $struktur = $this->group($project, 'Struktur');
        $creator = $this->member($project, 'NRPSVCCRE', ProjectRole::Inspector);
        $member = $this->member($project, 'NRPSVCMEM', ProjectRole::Inspector);
        $outsider = $this->member($project, 'NRPSVCOUT', ProjectRole::Inspector);
        $coordinator = $this->member($project, 'NRPSVCCO2', ProjectRole::Coordinator);
        $struktur->users()->attach([$creator->id, $member->id]);
        $inspection = $this->inspection($project, $creator, $struktur);

        /** @var InspectionGroupService $groups */
        $groups = app(InspectionGroupService::class);

        $this->assertTrue($groups->canManage($creator, $inspection));
        $this->assertTrue($groups->canManage($member, $inspection));
        $this->assertTrue($groups->canManage($coordinator, $inspection));
        $this->assertFalse($groups->canManage($outsider, $inspection));
    }

    public function test_sync_members_rejects_users_outside_the_project(): void
    {
        $project = $this->project('SVC003');
        $group = $this->defaultGroup($project);
        $outsider = User::factory()->create(['nrp' => 'NRPSVCBAD']);

        $this->expectException(ValidationException::class);

        app(InspectionGroupService::class)->syncMembers($group, [$outsider->id]);
    }

    public function test_move_inspection_updates_group_and_records_activity(): void
    {
        $project = $this->project('SVC004');
        $umum = $this->defaultGroup($project);
        $target = $this->group($project, 'Struktur');
        $creator = $this->member($project, 'NRPSVCMOV', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $creator, $umum);

        app(InspectionGroupService::class)->moveInspection($inspection, $target, $creator);

        $this->assertSame($target->id, $inspection->fresh()->group_id);
        $this->assertSame($creator->id, $inspection->fresh()->updated_by);
        $this->assertDatabaseHas('activity_logs', [
            'project_id' => $project->id,
            'actor_id' => $creator->id,
            'action' => 'inspection.group_moved',
            'subject_type' => $inspection->getMorphClass(),
            'subject_id' => $inspection->id,
        ]);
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

    private function member(Project $project, string $nrp, ProjectRole $role): User
    {
        $user = User::factory()->create([
            'nrp' => $nrp,
            'system_role' => SystemRole::User,
        ]);

        $project->users()->attach($user->id, [
            'role' => $role->value,
            'position_title' => $role->value,
        ]);

        return $user;
    }

    private function defaultGroup(Project $project): InspectionGroup
    {
        return $project->inspectionGroups()->where('name', 'Umum')->firstOrFail();
    }

    private function group(Project $project, string $name): InspectionGroup
    {
        return InspectionGroup::create([
            'project_id' => $project->id,
            'name' => $name,
            'is_default' => false,
            'is_active' => true,
        ]);
    }

    private function inspection(Project $project, User $creator, InspectionGroup $group): Inspection
    {
        $category = InspectionCategory::create([
            'project_id' => $project->id,
            'name' => 'Struktur',
        ]);

        return Inspection::create([
            'project_id' => $project->id,
            'document_number' => 'SIR/001/'.$project->code.'/2026',
            'category_id' => $category->id,
            'group_id' => $group->id,
            'created_by' => $creator->id,
            'inspector_name' => $creator->name,
            'inspected_at' => now(),
            'work_area' => 'Area A',
            'description' => 'Temuan uji.',
            'status' => InspectionStatus::Open->value,
        ]);
    }
}
