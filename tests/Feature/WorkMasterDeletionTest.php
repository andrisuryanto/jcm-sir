<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\SystemRole;
use App\Models\Inspection;
use App\Models\InspectionCategory;
use App\Models\Memo;
use App\Models\MemoAspect;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkArea;
use App\Models\WorkPackage;
use App\Services\ActiveProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkMasterDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_unused_work_package_can_be_deleted_with_success_toast(): void
    {
        $project = $this->project('WMPKGDEL');
        $admin = $this->member($project, 'NRPWMPKGDEL01', ProjectRole::ProjectAdmin);
        $workPackage = $this->workPackage($project, 'Paket belum dipakai');

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->delete(route('setup.work-packages.destroy', [
                'project' => $project->id,
                'workPackage' => $workPackage->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('success', 'Paket pekerjaan berhasil dihapus.');

        $this->assertDatabaseMissing('work_packages', ['id' => $workPackage->id]);
    }

    public function test_work_package_referenced_by_memo_cannot_be_deleted(): void
    {
        $project = $this->project('WMPKGMEMO');
        $admin = $this->member($project, 'NRPWMPKGMEMO01', ProjectRole::ProjectAdmin);
        $workPackage = $this->workPackage($project, 'Paket sudah dipakai memo');
        $inspection = $this->inspection($project, $admin, $workPackage);
        $this->memo($project, $admin, $inspection, $workPackage);

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->delete(route('setup.work-packages.destroy', [
                'project' => $project->id,
                'workPackage' => $workPackage->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('error', 'Paket pekerjaan tidak dapat dihapus karena sudah digunakan pada SIR/memo. Nonaktifkan saja.');

        $this->assertDatabaseHas('work_packages', ['id' => $workPackage->id]);
    }

    public function test_unused_work_area_can_be_deleted_with_success_toast(): void
    {
        $project = $this->project('WMAREADEL');
        $admin = $this->member($project, 'NRPWMAREADEL01', ProjectRole::ProjectAdmin);
        $workArea = $this->workArea($project, 'Area belum dipakai');

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->delete(route('setup.work-areas.destroy', [
                'project' => $project->id,
                'workArea' => $workArea->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('success', 'Area pekerjaan berhasil dihapus.');

        $this->assertDatabaseMissing('work_areas', ['id' => $workArea->id]);
    }

    public function test_work_area_referenced_by_inspection_cannot_be_deleted(): void
    {
        $project = $this->project('WMAREAINS');
        $admin = $this->member($project, 'NRPWMAREAINS01', ProjectRole::ProjectAdmin);
        $workPackage = $this->workPackage($project, 'Paket struktur');
        $workArea = $this->workArea($project, 'Area sudah dipakai SIR');
        $this->inspection($project, $admin, $workPackage, $workArea);

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->delete(route('setup.work-areas.destroy', [
                'project' => $project->id,
                'workArea' => $workArea->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('error', 'Area pekerjaan tidak dapat dihapus karena sudah digunakan pada SIR. Nonaktifkan saja.');

        $this->assertDatabaseHas('work_areas', ['id' => $workArea->id]);
    }

    public function test_update_work_master_uses_action_specific_success_messages(): void
    {
        $project = $this->project('WMTOAST');
        $admin = $this->member($project, 'NRPWMTOAST01', ProjectRole::ProjectAdmin);
        $workPackage = $this->workPackage($project, 'Paket untuk toast');

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->put(route('setup.work-master.update', $project), [
                'action' => 'package_created',
                'work_packages' => [[
                    'name' => 'Paket baru',
                    'sort_order' => 2,
                    'is_active' => true,
                ]],
                'work_areas' => [],
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Paket pekerjaan berhasil ditambahkan.');

        $this->put(route('setup.work-master.update', $project), [
            'action' => 'package_deactivated',
            'work_packages' => [[
                'id' => $workPackage->id,
                'name' => $workPackage->name,
                'sort_order' => 1,
                'is_active' => false,
            ]],
            'work_areas' => [],
        ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Paket pekerjaan berhasil dinonaktifkan.');

        $this->assertFalse($workPackage->refresh()->is_active);
    }

    private function project(string $code): Project
    {
        $project = Project::create([
            'code' => $code,
            'name' => 'Proyek '.$code,
            'status' => ProjectStatus::Active,
            'number_format' => 'SIR/{seq}/{code}/{year}',
            'memo_number_format' => 'MEMO/{seq}/{code}/{year}',
        ]);

        MemoAspect::create([
            'project_id' => $project->id,
            'name' => 'Material',
        ]);

        return $project;
    }

    private function member(Project $project, string $nrp, ProjectRole $role): User
    {
        $user = User::factory()->create([
            'nrp' => $nrp,
            'system_role' => SystemRole::User,
        ]);

        $project->users()->attach($user->id, [
            'role' => $role->value,
            'position_title' => 'Personel',
        ]);

        return $user;
    }

    private function workPackage(Project $project, string $name): WorkPackage
    {
        return WorkPackage::create([
            'project_id' => $project->id,
            'name' => $name,
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    private function workArea(Project $project, string $name): WorkArea
    {
        return WorkArea::create([
            'project_id' => $project->id,
            'name' => $name,
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    private function inspection(
        Project $project,
        User $creator,
        WorkPackage $workPackage,
        ?WorkArea $workArea = null,
    ): Inspection {
        $category = InspectionCategory::create([
            'project_id' => $project->id,
            'name' => 'Struktur',
        ]);
        $workArea ??= $this->workArea($project, 'Area A');

        return Inspection::create([
            'project_id' => $project->id,
            'document_number' => 'SIR/001/'.$project->code.'/'.now()->year,
            'category_id' => $category->id,
            'group_id' => $project->inspectionGroups()->where('name', 'Umum')->firstOrFail()->id,
            'created_by' => $creator->id,
            'inspector_name' => $creator->name,
            'inspected_at' => now(),
            'work_area' => $workArea->name,
            'work_name' => $workPackage->name,
            'work_package_id' => $workPackage->id,
            'work_area_id' => $workArea->id,
            'description' => 'Temuan lapangan',
            'follow_up' => 'Perbaiki temuan',
            'status' => 'open',
        ]);
    }

    private function memo(
        Project $project,
        User $creator,
        Inspection $inspection,
        WorkPackage $workPackage,
    ): Memo {
        return Memo::create([
            'project_id' => $project->id,
            'inspection_id' => $inspection->id,
            'document_number' => 'MEMO/001/'.$project->code.'/'.now()->year,
            'aspect_id' => $project->aspects()->firstOrFail()->id,
            'created_by' => $creator->id,
            'issuer_name' => $creator->name,
            'addressee' => 'PT Kontraktor',
            'work_name' => $workPackage->name,
            'work_package_id' => $workPackage->id,
            'work_name_needs_review' => false,
            'work_area' => $inspection->work_area,
            'body' => $inspection->description,
            'instruction' => $inspection->follow_up,
            'cc' => [],
            'deadline_days' => 3,
            'issued_at' => now()->toDateString(),
            'status' => 'open',
        ]);
    }
}
