<?php

namespace Tests\Feature;

use App\Actions\AddProjectMemberAction;
use App\Actions\CreateInspectionGroupAction;
use App\Actions\DeleteInspectionGroupAction;
use App\Actions\MoveInspectionGroupAction;
use App\Actions\ReopenInspectionAction;
use App\Actions\SyncInspectionGroupMembersAction;
use App\Actions\UpdateInspectionGroupAction;
use App\Enums\InspectionStatus;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\SystemRole;
use App\Models\ActivityLog;
use App\Models\Inspection;
use App\Models\InspectionCategory;
use App\Models\InspectionGroup;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InspectionGroupActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_group_crud_actions_record_activity(): void
    {
        $project = $this->project('ACT001');
        $admin = $this->member($project, 'NRPA001ADM', ProjectRole::ProjectAdmin);

        $group = app(CreateInspectionGroupAction::class)->execute($admin, $project, [
            'name' => 'Struktur',
            'description' => 'Pekerjaan struktur',
        ]);
        $this->assertSame('Struktur', $group->name);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'group.created',
            'subject_id' => $group->id,
        ]);

        app(UpdateInspectionGroupAction::class)->execute($admin, $group, [
            'name' => 'Struktur Atas',
            'is_active' => true,
        ]);
        $this->assertSame('Struktur Atas', $group->fresh()->name);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'group.updated',
            'subject_id' => $group->id,
        ]);

        app(DeleteInspectionGroupAction::class)->execute($admin, $group);
        $this->assertDatabaseMissing('inspection_groups', ['id' => $group->id]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'group.deleted',
            'subject_id' => $group->id,
        ]);
    }

    public function test_default_group_cannot_be_deleted_or_renamed(): void
    {
        $project = $this->project('ACT002');
        $admin = $this->member($project, 'NRPA002ADM', ProjectRole::ProjectAdmin);
        $umum = $project->inspectionGroups()->where('name', 'Umum')->firstOrFail();

        try {
            app(DeleteInspectionGroupAction::class)->execute($admin, $umum);
            $this->fail('Kelompok default seharusnya tidak bisa dihapus.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('inspection_groups', ['id' => $umum->id]);
        }

        $this->expectException(ValidationException::class);
        app(UpdateInspectionGroupAction::class)->execute($admin, $umum, ['name' => 'Umum Baru']);
    }

    public function test_sync_members_action_records_membership_changes(): void
    {
        $project = $this->project('ACT003');
        $admin = $this->member($project, 'NRPA003ADM', ProjectRole::ProjectAdmin);
        $inspector = $this->member($project, 'NRPA003INS', ProjectRole::Inspector);
        $group = $this->group($project, 'Struktur');

        app(SyncInspectionGroupMembersAction::class)->execute($admin, $group, [$inspector->id]);

        $this->assertTrue($group->fresh()->users->contains($inspector));
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'group.members_synced',
            'subject_id' => $group->id,
        ]);
    }

    public function test_move_group_action_requires_coordinator(): void
    {
        $project = $this->project('ACT004');
        $umum = $project->inspectionGroups()->where('name', 'Umum')->firstOrFail();
        $target = $this->group($project, 'Struktur');
        $inspector = $this->member($project, 'NRPA004INS', ProjectRole::Inspector);
        $coordinator = $this->member($project, 'NRPA004COORD', ProjectRole::Coordinator);
        $inspection = $this->inspection($project, $inspector, $umum);

        try {
            app(MoveInspectionGroupAction::class)->execute($inspector, $inspection, $target);
            $this->fail('Inspector seharusnya tidak bisa memindahkan kelompok SIR.');
        } catch (ValidationException) {
            $this->assertSame($umum->id, $inspection->fresh()->group_id);
        }

        app(MoveInspectionGroupAction::class)->execute($coordinator, $inspection, $target);
        $this->assertSame($target->id, $inspection->fresh()->group_id);
    }

    public function test_reopen_inspection_requires_coordinator_and_reason(): void
    {
        $project = $this->project('ACT005');
        $umum = $project->inspectionGroups()->where('name', 'Umum')->firstOrFail();
        $inspector = $this->member($project, 'NRPA005INS', ProjectRole::Inspector);
        $coordinator = $this->member($project, 'NRPA005COORD', ProjectRole::Coordinator);
        $inspection = $this->inspection($project, $inspector, $umum);
        $inspection->update([
            'status' => InspectionStatus::Closed->value,
            'closed_at' => now(),
            'closed_by' => $inspector->id,
        ]);

        try {
            app(ReopenInspectionAction::class)->execute($inspector, $inspection, 'Perbaikan belum selesai.');
            $this->fail('Inspector seharusnya tidak bisa membuka kembali SIR.');
        } catch (ValidationException) {
            $this->assertSame(InspectionStatus::Closed, $inspection->fresh()->status);
        }

        $result = app(ReopenInspectionAction::class)->execute($coordinator, $inspection, 'Perbaikan belum selesai.');

        $this->assertSame(InspectionStatus::Open, $result->status);
        $this->assertNull($result->closed_at);
        $this->assertSame($coordinator->id, $result->updated_by);
        $this->assertDatabaseHas('inspection_status_logs', [
            'inspection_id' => $inspection->id,
            'from_status' => InspectionStatus::Closed->value,
            'to_status' => InspectionStatus::Open->value,
            'note' => 'Perbaikan belum selesai.',
        ]);
        $this->assertTrue(ActivityLog::query()->where('action', 'inspection.reopened')->exists());
    }

    public function test_adding_inspector_to_project_with_only_umum_joins_umum(): void
    {
        $project = $this->project('ACT006');
        $admin = $this->member($project, 'NRPA006ADM', ProjectRole::ProjectAdmin);

        app(AddProjectMemberAction::class)->execute($admin, $project, [
            'nrp' => 'NRPA006NEW',
            'name' => 'Inspector Baru',
            'position_title' => 'Inspector',
            'job_title_level' => 4,
            'role' => ProjectRole::Inspector->value,
        ]);

        $newMember = User::query()->where('nrp', 'NRPA006NEW')->firstOrFail();
        $umum = $project->inspectionGroups()->where('name', 'Umum')->firstOrFail();

        $this->assertTrue($umum->fresh()->users->contains($newMember));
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
