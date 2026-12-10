<?php

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\InspectionStatus;
use App\Enums\MemoStatus;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Models\ActivityLog;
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
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InspectionGroupUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_creation_page_exposes_groups_and_store_requires_selected_group(): void
    {
        Storage::fake('local');

        $project = $this->project('GRPUI01');
        $inspector = $this->member($project, 'NRPUIINS01', ProjectRole::Inspector);
        $default = $this->defaultGroup($project);
        $target = $this->group($project, 'Struktur');
        $default->users()->attach($inspector->id);
        $target->users()->attach($inspector->id);

        $category = InspectionCategory::create([
            'project_id' => $project->id,
            'name' => 'Struktur',
        ]);
        $workPackage = WorkPackage::create([
            'project_id' => $project->id,
            'name' => 'Pekerjaan A',
            'is_active' => true,
        ]);
        $workArea = WorkArea::create([
            'project_id' => $project->id,
            'name' => 'Area A',
            'is_active' => true,
        ]);

        $this->actingAs($inspector)
            ->withSession($this->activeProjectSession($project))
            ->get(route('findings.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('findings/create')
                ->has('groups', 2));

        $payload = [
            'category_id' => $category->id,
            'inspector_name' => $inspector->name,
            'inspected_at' => now()->toDateTimeString(),
            'work_package_id' => $workPackage->id,
            'work_area_id' => $workArea->id,
            'description' => 'Temuan uji',
        ];

        $this->post(route('findings.store'), [
            ...$payload,
            'photos' => [UploadedFile::fake()->image('tanpa-grup.jpg')],
        ])->assertSessionHasErrors('group_id');

        $this->post(route('findings.store'), [
            ...$payload,
            'group_id' => $target->id,
            'photos' => [UploadedFile::fake()->image('dengan-grup.jpg')],
        ])->assertRedirect(route('findings.index'));

        $this->assertDatabaseHas('inspections', [
            'project_id' => $project->id,
            'group_id' => $target->id,
        ]);
    }

    public function test_inspection_index_filters_by_team_scope_and_group(): void
    {
        $project = $this->project('GRPUI02');
        $inspector = $this->member($project, 'NRPUIINS02', ProjectRole::Inspector);
        $coordinator = $this->member($project, 'NRPUICOO02', ProjectRole::Coordinator);
        $default = $this->defaultGroup($project);
        $target = $this->group($project, 'Struktur');
        $default->users()->attach($inspector->id);

        $first = $this->inspection($project, $inspector, $default, now()->subDay());
        $second = $this->inspection($project, $inspector, $target, now());

        $this->actingAs($inspector)
            ->withSession($this->activeProjectSession($project))
            ->get(route('findings.index', ['group_scope' => 'mine']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('findings/index')
                ->has('inspections.data', 1)
                ->where('inspections.data.0.id', $first->id)
                ->where('inspections.data.0.group.id', $default->id)
                ->where('filters.group_scope', 'mine'));

        $this->get(route('findings.index', ['group_scope' => 'all']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('inspections.data', 2)
                ->where('inspections.data.0.id', $second->id)
                ->where('filters.group_scope', 'all'));

        $this->actingAs($coordinator)
            ->withSession($this->activeProjectSession($project))
            ->get(route('findings.index', [
                'group_scope' => 'all',
                'group_id' => $target->id,
            ]))->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('inspections.data', 1)
                ->where('inspections.data.0.id', $second->id)
                ->where('filters.group_id', (string) $target->id));
    }

    public function test_inspection_detail_exposes_group_actions_and_activity_logs(): void
    {
        $project = $this->project('GRPUI03');
        $inspector = $this->member($project, 'NRPUIINS03', ProjectRole::Inspector);
        $coordinator = $this->member($project, 'NRPUICOO03', ProjectRole::Coordinator);
        $default = $this->defaultGroup($project);
        $target = $this->group($project, 'Struktur');
        $inspection = $this->inspection(
            $project,
            $inspector,
            $default,
            now(),
            InspectionStatus::Closed,
        );

        $this->actingAs($coordinator)
            ->withSession($this->activeProjectSession($project))
            ->post(route('inspections.move-group', $inspection), ['group_id' => $target->id])
            ->assertRedirect(route('findings.show', $inspection));

        $this->get(route('findings.show', $inspection))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('findings/show')
                ->where('inspection.group.id', $target->id)
                ->where('can_move_group', true)
                ->where('can_reopen', true)
                ->has('groups', 2)
                ->has('inspection.activity_logs', 1)
                ->where('inspection.activity_logs.0.action', 'inspection.group_moved'));
    }

    public function test_memo_index_and_detail_mirror_inspection_group_and_activity_logs(): void
    {
        $project = $this->project('GRPUI04');
        $inspector = $this->member($project, 'NRPUIINS04', ProjectRole::Inspector);
        $default = $this->defaultGroup($project);
        $target = $this->group($project, 'Struktur');
        $default->users()->attach($inspector->id);

        $firstInspection = $this->inspection($project, $inspector, $default, now()->subDay());
        $secondInspection = $this->inspection($project, $inspector, $target, now());
        $firstMemo = $this->memo($project, $firstInspection, $inspector, 'MEMO/001/GRPUI04/'.now()->year, now()->subDay());
        $secondMemo = $this->memo($project, $secondInspection, $inspector, 'MEMO/002/GRPUI04/'.now()->year, now());

        ActivityLog::create([
            'project_id' => $project->id,
            'actor_id' => $inspector->id,
            'action' => 'memo.updated',
            'subject_type' => Memo::class,
            'subject_id' => $secondMemo->id,
            'changes' => ['body' => ['from' => 'Lama', 'to' => 'Baru']],
        ]);

        $this->actingAs($inspector)
            ->withSession($this->activeProjectSession($project))
            ->get(route('memos.index', ['group_scope' => 'mine']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('memos/index')
                ->has('memos.data', 1)
                ->where('memos.data.0.id', $firstMemo->id)
                ->where('memos.data.0.group.id', $default->id));

        $this->get(route('memos.index', ['group_scope' => 'all']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('memos.data', 2)
                ->where('memos.data.0.id', $secondMemo->id));

        $this->get(route('memos.show', $secondMemo))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('memos/show')
                ->where('memo.inspection.group.id', $target->id)
                ->has('memo.activity_logs', 1)
                ->where('memo.activity_logs.0.action', 'memo.updated'));
    }

    /** @return array<string, int> */
    private function activeProjectSession(Project $project): array
    {
        return [ActiveProjectService::SESSION_KEY => $project->id];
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
        CarbonInterface $inspectedAt,
        InspectionStatus $status = InspectionStatus::Open,
    ): Inspection {
        $category = InspectionCategory::firstOrCreate([
            'project_id' => $project->id,
            'name' => 'Struktur',
        ]);

        return Inspection::create([
            'project_id' => $project->id,
            'document_number' => 'SIR/'.$inspectedAt->timestamp.'/'.$project->code.'/'.now()->year,
            'category_id' => $category->id,
            'group_id' => $group->id,
            'created_by' => $creator->id,
            'inspector_name' => $creator->name,
            'inspected_at' => $inspectedAt,
            'work_area' => 'Area A',
            'description' => 'Temuan',
            'status' => $status->value,
        ]);
    }

    private function memo(
        Project $project,
        Inspection $inspection,
        User $creator,
        string $documentNumber,
        CarbonInterface $issuedAt,
    ): Memo {
        return Memo::create([
            'project_id' => $project->id,
            'inspection_id' => $inspection->id,
            'document_number' => $documentNumber,
            'approval_status' => ApprovalStatus::Approved,
            'aspect_id' => $project->aspects()->firstOrFail()->id,
            'created_by' => $creator->id,
            'issuer_name' => $creator->name,
            'addressee' => 'PT Kontraktor',
            'work_area' => 'Area A',
            'body' => 'Isi memo',
            'instruction' => 'Instruksi',
            'cc' => [],
            'deadline_days' => 3,
            'issued_at' => $issuedAt,
            'status' => MemoStatus::Open,
        ]);
    }
}
