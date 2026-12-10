<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\SystemRole;
use App\Models\ApprovalSetting;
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
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MemoWorkMasterBehaviorTest extends TestCase
{
    use RefreshDatabase;

    public function test_work_master_setup_persists_contractor_and_attention_to(): void
    {
        $project = $this->project('MEMWMSET');
        $admin = $this->member($project, 'NRPMEMWMSET01', ProjectRole::ProjectAdmin);

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->put(route('setup.work-master.update', $project), [
                'mode' => 'manage',
                'work_packages' => [[
                    'name' => 'Pengecoran Kolom Struktur',
                    'contractor' => 'PT Nusantara Konstruksi',
                    'attention_to' => 'Site Manager',
                    'sort_order' => 1,
                    'is_active' => true,
                ]],
                'work_areas' => [],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('work_packages', [
            'project_id' => $project->id,
            'name' => 'Pengecoran Kolom Struktur',
            'contractor' => 'PT Nusantara Konstruksi',
            'attention_to' => 'Site Manager',
        ]);

        $this->get(route('projects.setup.edit', ['project' => $project->id, 'tab' => 'work']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('setup/settings')
                ->where('work_packages.0.contractor', 'PT Nusantara Konstruksi')
                ->where('work_packages.0.attention_to', 'Site Manager'));
    }

    public function test_memo_create_page_receives_work_package_recipient_defaults(): void
    {
        $project = $this->project('MEMWMPAGE');
        $inspector = $this->member($project, 'NRPMEMWMPAGE01', ProjectRole::Inspector);
        $workPackage = WorkPackage::create([
            'project_id' => $project->id,
            'name' => 'Pengecoran Kolom Struktur',
            'contractor' => 'PT Nusantara Konstruksi',
            'attention_to' => 'Site Manager',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $inspection = $this->inspection($project, $inspector, $workPackage);

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('memos.create', ['inspection' => $inspection->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('memos/create')
                ->where('inspection.work_package_id', $workPackage->id)
                ->where('work_packages.0.contractor', 'PT Nusantara Konstruksi')
                ->where('work_packages.0.attention_to', 'Site Manager'));
    }

    public function test_memo_from_free_text_is_flagged_for_review(): void
    {
        $project = $this->project('MEMWMFALLBACK');
        $inspector = $this->member($project, 'NRPMEMWMFALLBACK01', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $inspector);

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('memos.store'), $this->payload($inspection, [
                'work_package_id' => null,
                'work_name' => 'Pengecoran Kolom Struktur',
            ]))
            ->assertRedirect();

        $memo = Memo::query()->firstOrFail();
        $this->assertNull($memo->work_package_id);
        $this->assertSame('Pengecoran Kolom Struktur', $memo->work_name);
        $this->assertTrue($memo->work_name_needs_review);
    }

    public function test_memo_uses_selected_work_package_snapshot_and_recipient(): void
    {
        $project = $this->project('MEMWMSNAP');
        $inspector = $this->member($project, 'NRPMEMWMSNAP01', ProjectRole::Inspector);
        $workPackage = WorkPackage::create([
            'project_id' => $project->id,
            'name' => 'Pengecoran Kolom Struktur',
            'contractor' => 'PT Nusantara Konstruksi',
            'attention_to' => 'Site Manager',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $inspection = $this->inspection($project, $inspector, $workPackage);

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('memos.store'), $this->payload($inspection, [
                'work_package_id' => $workPackage->id,
                'work_name' => 'Teks manual yang diubah',
                'addressee' => 'PT Penerima Manual',
            ]))
            ->assertRedirect();

        $memo = Memo::query()->firstOrFail();
        $this->assertSame($workPackage->id, $memo->work_package_id);
        $this->assertSame('Pengecoran Kolom Struktur', $memo->work_name);
        $this->assertFalse($memo->work_name_needs_review);
        $this->assertSame('PT Penerima Manual', $memo->addressee);
    }

    public function test_memo_requires_work_name_when_no_work_package_is_selected(): void
    {
        $project = $this->project('MEMWMREQ');
        $inspector = $this->member($project, 'NRPMEMWMREQ01', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $inspector);

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('memos.store'), $this->payload($inspection, [
                'work_package_id' => null,
                'work_name' => '',
            ]))
            ->assertSessionHasErrors('work_name');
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

        ApprovalSetting::where('project_id', $project->id)
            ->where('document_type', 'memo')
            ->update(['is_required' => false]);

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

    private function inspection(
        Project $project,
        User $creator,
        ?WorkPackage $workPackage = null,
    ): Inspection {
        $category = InspectionCategory::create([
            'project_id' => $project->id,
            'name' => 'Struktur',
        ]);
        $workPackage ??= WorkPackage::create([
            'project_id' => $project->id,
            'name' => 'Pekerjaan Struktur',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $workArea = WorkArea::create([
            'project_id' => $project->id,
            'name' => 'Area A',
            'sort_order' => 1,
            'is_active' => true,
        ]);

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

    /** @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function payload(Inspection $inspection, array $overrides = []): array
    {
        $aspect = $inspection->project->aspects()->firstOrFail();

        return array_merge([
            'inspection_id' => $inspection->id,
            'aspect_id' => $aspect->id,
            'addressee' => 'PT Kontraktor',
            'attention_to' => 'Site Manager',
            'work_package_id' => null,
            'work_name' => 'Pengecoran Kolom Struktur',
            'work_area' => $inspection->work_area,
            'body' => $inspection->description,
            'instruction' => $inspection->follow_up,
            'cc' => [],
            'deadline_days' => 3,
        ], $overrides);
    }
}
