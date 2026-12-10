<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\SystemRole;
use App\Models\InspectionCategory;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkArea;
use App\Models\WorkPackage;
use App\Services\ActiveProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WorkMasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_creator_can_quick_add_work_master_data_from_sir_form(): void
    {
        $project = $this->project('WORKMASTER');
        $creator = $this->member($project, 'NRPWORKMASTER01', ProjectRole::Inspector);

        $this->actingAs($creator)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id]);

        $this->postJson(route('findings.work-packages.store'), ['name' => 'Pekerjaan Struktur'])
            ->assertCreated()
            ->assertJsonPath('work_package.name', 'Pekerjaan Struktur');

        $this->postJson(route('findings.work-areas.store'), ['name' => 'Lantai 2 / Zona A'])
            ->assertCreated()
            ->assertJsonPath('work_area.name', 'Lantai 2 / Zona A');

        $this->assertDatabaseHas('work_packages', [
            'project_id' => $project->id,
            'name' => 'Pekerjaan Struktur',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $this->assertDatabaseHas('work_areas', [
            'project_id' => $project->id,
            'name' => 'Lantai 2 / Zona A',
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    public function test_duplicate_work_master_names_are_rejected_within_the_project(): void
    {
        $project = $this->project('WORKDUP');
        $creator = $this->member($project, 'NRPWORKDUP01', ProjectRole::Inspector);
        WorkPackage::create(['project_id' => $project->id, 'name' => 'Pekerjaan Struktur']);
        WorkArea::create(['project_id' => $project->id, 'name' => 'Lantai 2']);

        $this->actingAs($creator)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id]);

        $this->postJson(route('findings.work-packages.store'), ['name' => 'Pekerjaan Struktur'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->postJson(route('findings.work-areas.store'), ['name' => 'Lantai 2'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_viewer_cannot_quick_add_work_master_data(): void
    {
        $project = $this->project('WORKVIEW');
        $viewer = $this->member($project, 'NRPWORKVIEW01', ProjectRole::Viewer);

        $this->actingAs($viewer)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id]);

        $this->postJson(route('findings.work-packages.store'), ['name' => 'Pekerjaan Struktur'])
            ->assertForbidden();
        $this->postJson(route('findings.work-areas.store'), ['name' => 'Lantai 2'])
            ->assertForbidden();
    }

    public function test_sir_uses_selected_work_master_names_as_snapshots(): void
    {
        Storage::fake('local');

        $project = $this->project('WORKSIR');
        $creator = $this->member($project, 'NRPWORKSIR01', ProjectRole::Inspector);
        $category = InspectionCategory::create([
            'project_id' => $project->id,
            'name' => 'Struktur',
        ]);
        $workPackage = WorkPackage::create([
            'project_id' => $project->id,
            'name' => 'Pekerjaan Struktur',
        ]);
        $workArea = WorkArea::create([
            'project_id' => $project->id,
            'name' => 'Lantai 2 / Zona A',
        ]);

        $this->actingAs($creator)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('findings.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('findings/create')
                ->where('work_packages.0.name', 'Pekerjaan Struktur')
                ->where('work_areas.0.name', 'Lantai 2 / Zona A'));

        $this->post(route('findings.store'), [
            'category_id' => $category->id,
            'inspector_name' => $creator->name,
            'inspected_at' => now()->toDateTimeString(),
            'work_package_id' => $workPackage->id,
            'work_area_id' => $workArea->id,
            'description' => 'Temuan lapangan',
            'photos' => [UploadedFile::fake()->image('sir.jpg')],
        ])->assertRedirect(route('findings.index'));

        $this->assertDatabaseHas('inspections', [
            'project_id' => $project->id,
            'work_name' => 'Pekerjaan Struktur',
            'work_area' => 'Lantai 2 / Zona A',
            'work_package_id' => $workPackage->id,
            'work_area_id' => $workArea->id,
        ]);
    }

    public function test_project_admin_can_manage_work_master_from_settings(): void
    {
        $project = $this->project('WORKSETTINGS');
        $admin = $this->member($project, 'NRPWORKSETTINGS01', ProjectRole::ProjectAdmin);
        $workPackage = WorkPackage::create([
            'project_id' => $project->id,
            'name' => 'Pekerjaan Struktur',
            'sort_order' => 1,
        ]);
        $workArea = WorkArea::create([
            'project_id' => $project->id,
            'name' => 'Lantai 2',
            'sort_order' => 1,
        ]);

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('projects.setup.edit', ['project' => $project->id, 'tab' => 'work']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('setup/settings')
                ->where('tab', 'work')
                ->where('work_packages.0.name', 'Pekerjaan Struktur')
                ->where('work_areas.0.name', 'Lantai 2'));

        $this->put(route('setup.work-master.update', $project), [
            'mode' => 'manage',
            'work_packages' => [
                [
                    'id' => $workPackage->id,
                    'name' => 'Pekerjaan Struktur Lanjutan',
                    'sort_order' => 2,
                    'is_active' => false,
                ],
                ['name' => 'Pekerjaan MEP', 'sort_order' => 1, 'is_active' => true],
            ],
            'work_areas' => [
                [
                    'id' => $workArea->id,
                    'name' => 'Lantai 2 / Zona A',
                    'sort_order' => 1,
                    'is_active' => true,
                ],
            ],
        ])->assertRedirect(route('projects.setup.edit', [
            'project' => $project->id,
            'tab' => 'work',
        ]));

        $this->assertDatabaseHas('work_packages', [
            'id' => $workPackage->id,
            'name' => 'Pekerjaan Struktur Lanjutan',
            'is_active' => false,
            'sort_order' => 2,
        ]);
        $this->assertDatabaseHas('work_packages', [
            'project_id' => $project->id,
            'name' => 'Pekerjaan MEP',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('work_areas', [
            'id' => $workArea->id,
            'name' => 'Lantai 2 / Zona A',
        ]);
    }

    public function test_duplicate_work_master_rows_are_rejected_from_settings(): void
    {
        $project = $this->project('WORKDUPROWS');
        $admin = $this->member($project, 'NRPWORKDUPROWS01', ProjectRole::ProjectAdmin);

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->putJson(route('setup.work-master.update', $project), [
                'work_packages' => [
                    ['name' => 'Pekerjaan Struktur'],
                    ['name' => 'Pekerjaan Struktur'],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('work_packages.1.name');
    }

    public function test_non_admin_cannot_manage_work_master_from_settings(): void
    {
        $project = $this->project('WORKNONADMIN');
        $viewer = $this->member($project, 'NRPWORKNONADMIN01', ProjectRole::Viewer);

        $this->actingAs($viewer)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->putJson(route('setup.work-master.update', $project), [
                'work_packages' => [['name' => 'Pekerjaan Struktur']],
            ])
            ->assertForbidden();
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
            'position_title' => 'Personel',
        ]);

        return $user;
    }
}
