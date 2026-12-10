<?php

namespace Tests\Feature;

use App\Enums\InspectionStatus;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Models\Inspection;
use App\Models\InspectionCategory;
use App\Models\InspectionGroup;
use App\Models\Memo;
use App\Models\MemoAspect;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkArea;
use App\Models\WorkPackage;
use App\Services\ActiveProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InspectionGroupPolicyRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_document_creation_abilities_follow_phase_five_roles(): void
    {
        $project = $this->project('GROUPPOL01');
        $admin = $this->member($project, 'NRPGPADM01', ProjectRole::ProjectAdmin);
        $coordinator = $this->member($project, 'NRPGPCOO01', ProjectRole::Coordinator);
        $inspector = $this->member($project, 'NRPGPINS01', ProjectRole::Inspector);

        $this->assertFalse(Gate::forUser($admin)->allows('create', Inspection::class));
        $this->assertFalse(Gate::forUser($admin)->allows('create', Memo::class));
        $this->assertTrue(Gate::forUser($coordinator)->allows('create', Inspection::class));
        $this->assertTrue(Gate::forUser($coordinator)->allows('create', Memo::class));
        $this->assertTrue(Gate::forUser($inspector)->allows('create', Inspection::class));
        $this->assertTrue(Gate::forUser($inspector)->allows('create', Memo::class));
    }

    public function test_project_admin_can_manage_groups_but_cannot_move_a_sir_group(): void
    {
        $project = $this->project('GROUPPOL02');
        $admin = $this->member($project, 'NRPGPADM02', ProjectRole::ProjectAdmin);
        $coordinator = $this->member($project, 'NRPGPCOO02', ProjectRole::Coordinator);
        $inspector = $this->member($project, 'NRPGPINS02', ProjectRole::Inspector);
        $umum = $this->defaultGroup($project);
        $target = $this->group($project, 'Struktur');
        $inspection = $this->inspection($project, $inspector, $umum);

        $this->assertTrue(Gate::forUser($admin)->allows('manageConfiguration', $project));
        $this->assertFalse(Gate::forUser($admin)->allows('moveGroup', $inspection));
        $this->assertTrue(Gate::forUser($coordinator)->allows('moveGroup', $inspection));

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('inspections.move-group', $inspection), ['group_id' => $target->id])
            ->assertForbidden();

        $this->actingAs($coordinator)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('inspections.move-group', $inspection), ['group_id' => $target->id])
            ->assertRedirect(route('findings.show', $inspection));

        $this->assertSame($target->id, $inspection->fresh()->group_id);
    }

    public function test_setup_group_routes_create_update_sync_members_and_delete(): void
    {
        $project = $this->project('GROUPPOL03');
        $admin = $this->member($project, 'NRPGPADM03', ProjectRole::ProjectAdmin);
        $inspector = $this->member($project, 'NRPGPINS03', ProjectRole::Inspector);
        $session = [ActiveProjectService::SESSION_KEY => $project->id];

        $this->actingAs($admin)
            ->withSession($session)
            ->post(route('setup.groups.store', $project), [
                'name' => 'Struktur',
                'description' => 'Bidang struktur',
            ])
            ->assertRedirect();

        $group = $project->inspectionGroups()->where('name', 'Struktur')->firstOrFail();

        $this->assertDatabaseHas('activity_logs', [
            'project_id' => $project->id,
            'actor_id' => $admin->id,
            'action' => 'group.created',
            'subject_id' => $group->id,
        ]);

        $this->put(route('setup.groups.update', $group), ['name' => 'Struktur', 'is_active' => false])
            ->assertRedirect();
        $this->assertFalse($group->fresh()->is_active);

        $this->put(route('setup.groups.members', $group), ['user_ids' => [$inspector->id]])
            ->assertRedirect();
        $this->assertTrue($group->users()->whereKey($inspector->id)->exists());

        $this->delete(route('setup.groups.destroy', $group))->assertRedirect();
        $this->assertDatabaseMissing('inspection_groups', ['id' => $group->id]);
    }

    public function test_setup_groups_tab_exposes_groups_and_memberships(): void
    {
        $project = $this->project('GROUPPOL07');
        $admin = $this->member($project, 'NRPGPADM07', ProjectRole::ProjectAdmin);
        $inspector = $this->member($project, 'NRPGPINS07', ProjectRole::Inspector);
        $umum = $this->defaultGroup($project);
        $struktur = $this->group($project, 'Struktur');
        $umum->users()->attach($inspector->id);
        $struktur->users()->attach($inspector->id);

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('projects.setup.edit', ['project' => $project, 'tab' => 'groups']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('setup/settings')
                ->where('tab', 'groups')
                ->has('groups', 2)
                ->where('groups.0.id', $umum->id)
                ->where('groups.0.is_default', true)
                ->has('group_members', 2)
                ->where('group_members.0.group_id', $umum->id)
                ->where('group_members.0.user_id', $inspector->id));
    }

    public function test_reopen_route_requires_coordinator_and_a_reason(): void
    {
        $project = $this->project('GROUPPOL04');
        $inspector = $this->member($project, 'NRPGPINS04', ProjectRole::Inspector);
        $coordinator = $this->member($project, 'NRPGPCOO04', ProjectRole::Coordinator);
        $group = $this->defaultGroup($project);
        $inspection = $this->inspection($project, $inspector, $group, InspectionStatus::Closed);
        $session = [ActiveProjectService::SESSION_KEY => $project->id];

        $this->actingAs($inspector)
            ->withSession($session)
            ->post(route('inspections.reopen', $inspection), ['reason' => 'Perlu ditinjau ulang.'])
            ->assertForbidden();

        $this->actingAs($coordinator)
            ->withSession($session)
            ->post(route('inspections.reopen', $inspection), ['reason' => 'pendek'])
            ->assertSessionHasErrors('reason');

        $this->post(route('inspections.reopen', $inspection), ['reason' => 'Perlu ditinjau ulang oleh koordinator.'])
            ->assertRedirect(route('findings.show', $inspection));

        $this->assertSame(InspectionStatus::Open, $inspection->fresh()->status);
        $this->assertSame($coordinator->id, $inspection->fresh()->updated_by);
        $this->assertDatabaseHas('inspection_status_logs', [
            'inspection_id' => $inspection->id,
            'from_status' => InspectionStatus::Closed->value,
            'to_status' => InspectionStatus::Open->value,
            'note' => 'Perlu ditinjau ulang oleh koordinator.',
        ]);
    }

    public function test_sir_creation_requires_group_selection_when_user_has_multiple_groups(): void
    {
        Storage::fake('local');

        $project = $this->project('GROUPPOL05');
        $inspector = $this->member($project, 'NRPGPINS05', ProjectRole::Inspector);
        $umum = $this->defaultGroup($project);
        $target = $this->group($project, 'Struktur');
        $umum->users()->attach($inspector->id);
        $target->users()->attach($inspector->id);

        $category = InspectionCategory::create(['project_id' => $project->id, 'name' => 'Struktur']);
        $workPackage = WorkPackage::create(['project_id' => $project->id, 'name' => 'Pekerjaan Struktur']);
        $workArea = WorkArea::create(['project_id' => $project->id, 'name' => 'Area A']);
        $payload = [
            'category_id' => $category->id,
            'inspector_name' => $inspector->name,
            'inspected_at' => now()->toDateTimeString(),
            'work_package_id' => $workPackage->id,
            'work_area_id' => $workArea->id,
            'description' => 'Temuan lapangan',
            'photos' => [UploadedFile::fake()->image('sir.jpg')],
        ];

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('findings.store'), $payload)
            ->assertSessionHasErrors('group_id');

        $this->post(route('findings.store'), $payload + ['group_id' => $target->id])
            ->assertRedirect(route('findings.index'));

        $this->assertSame($target->id, $project->inspections()->firstOrFail()->group_id);
    }

    public function test_memo_creation_is_rejected_for_a_sir_outside_the_users_group(): void
    {
        $project = $this->project('GROUPPOL06');
        $inspector = $this->member($project, 'NRPGPINS06', ProjectRole::Inspector);
        $creator = $this->member($project, 'NRPGPINS06C', ProjectRole::Inspector);
        $umum = $this->defaultGroup($project);
        $struktur = $this->group($project, 'Struktur');
        $inspection = $this->inspection($project, $creator, $struktur);

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('memos.store'), $this->memoPayload($project, $inspection))
            ->assertSessionHasErrors('inspection_id');

        $this->assertSame(0, $project->memos()->count());
        $this->assertTrue($umum->is_default);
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

        MemoAspect::create(['project_id' => $project->id, 'name' => 'Mutu']);

        return $project;
    }

    private function member(Project $project, string $nrp, ProjectRole $role): User
    {
        $user = User::factory()->create(['nrp' => $nrp]);

        $project->users()->attach($user, [
            'role' => $role->value,
            'position_title' => 'Posisi '.$role->value,
        ]);

        return $user;
    }

    private function defaultGroup(Project $project): InspectionGroup
    {
        return $project->inspectionGroups()->where('is_default', true)->firstOrFail();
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

    private function inspection(
        Project $project,
        User $creator,
        InspectionGroup $group,
        InspectionStatus $status = InspectionStatus::Open,
    ): Inspection {
        $category = InspectionCategory::firstOrCreate([
            'project_id' => $project->id,
            'name' => 'Struktur',
        ]);

        return Inspection::create([
            'project_id' => $project->id,
            'document_number' => 'SIR/001/'.$project->code.'/'.now()->year,
            'category_id' => $category->id,
            'group_id' => $group->id,
            'created_by' => $creator->id,
            'inspector_name' => $creator->name,
            'inspected_at' => now(),
            'work_area' => 'Area A',
            'description' => 'Temuan',
            'status' => $status->value,
        ]);
    }

    /** @return array<string, mixed> */
    private function memoPayload(Project $project, Inspection $inspection): array
    {
        return [
            'inspection_id' => $inspection->id,
            'aspect_id' => $project->aspects()->firstOrFail()->id,
            'addressee' => 'PT Kontraktor',
            'work_area' => 'Area A',
            'body' => 'Isi memo',
            'instruction' => 'Instruksi',
            'cc' => [],
            'deadline_days' => 3,
            'issued_at' => now()->toDateString(),
        ];
    }
}
