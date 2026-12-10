<?php

namespace Tests\Feature;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStatus;
use App\Enums\InspectionStatus;
use App\Enums\JobTitleLevel;
use App\Enums\LeadershipRole;
use App\Enums\MemoStatus;
use App\Enums\NotificationEvent;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Models\Approval;
use App\Models\Inspection;
use App\Models\InspectionCategory;
use App\Models\Memo;
use App\Models\Project;
use App\Models\User;
use App\Services\ActiveProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomeDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_exposes_role_specific_dashboard_for_inspector(): void
    {
        $project = $this->project('DASH-1');
        $user = $this->member($project, ProjectRole::Inspector);
        $category = InspectionCategory::create([
            'project_id' => $project->id,
            'name' => 'Kategori A',
            'sort_order' => 1,
        ]);

        $inspection = $this->inspection($project, $category, 'SIR/001/DASH-1/2026', InspectionStatus::Closed);
        $this->inspection($project, $category, 'SIR/002/DASH-1/2026', InspectionStatus::Open);

        Memo::factory()->create([
            'project_id' => $project->id,
            'inspection_id' => $inspection->id,
            'created_by' => $user->id,
            'approval_status' => 'draft',
        ]);

        $this->actingAs($user)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('home')
                ->where('meta.role', 'inspector')
                ->where('meta.tabs', ['sir', 'memo'])
                ->where('kpis.0.label', 'Total SIR')
                ->where('kpis.0.value', 2)
                ->where('kpis.3.id', 'M-04')
                ->where('kpis.3.value', 50)
                ->where('kpis.3.display', '50,0%')
                ->where('analysis.sir.summary', [
                    'total' => 2,
                    'closed' => 1,
                    'open' => 1,
                    'closing_rate' => 50,
                ])
                ->has('analysis.sir.categories', 1)
                ->where('analysis.sir.categories.0.name', 'Kategori A')
                ->where('analysis.sir.categories.0.total', 2)
                ->where('analysis.sir.categories.0.closed', 1)
                ->where('analysis.sir.categories.0.open', 1)
                ->where('analysis.sir.categories.0.percent', 100)
                ->where('analysis.sir.categories.0.closing_rate', 50)
                ->where('attention_groups.0.id', 'T-I1')
                ->has('attention_groups.1.items', 1)
                ->where('meta.filters.period', 'all'));
    }

    public function test_closing_rate_uses_creation_cohort_for_selected_period(): void
    {
        $project = $this->project('COH-1');
        $user = $this->member($project, ProjectRole::Coordinator);
        $category = InspectionCategory::create([
            'project_id' => $project->id,
            'name' => 'Kategori Cohort',
        ]);

        $old = $this->inspection($project, $category, 'SIR/OLD/COH-1/2026', InspectionStatus::Closed);
        $old->forceFill([
            'created_at' => now()->subDays(40),
            'updated_at' => now()->subDays(40),
        ])->save();

        $this->inspection($project, $category, 'SIR/NEW/COH-1/2026', InspectionStatus::Open);

        $this->actingAs($user)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('home', ['period' => '30d']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('meta.filters.period', '30d')
                ->where('kpis.0.value', 1)
                ->where('kpis.2.value', 0)
                ->where('kpis.3.value', 0)
                ->where('kpis.3.display', '0,0%'));

        $this->actingAs($user)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('home', ['period' => 'all']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('kpis.0.value', 2)
                ->where('kpis.2.value', 1)
                ->where('kpis.3.display', '50,0%'));
    }

    public function test_project_admin_sees_setup_attention_and_project_tab(): void
    {
        $project = $this->project('ADM-DASH');
        $user = $this->member($project, ProjectRole::ProjectAdmin);

        $this->actingAs($user)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('meta.role', 'project_admin')
                ->where('meta.tabs', ['project', 'sir', 'memo'])
                ->where('attention_groups.0.id', 'T-A1')
                ->has('analysis.project.setup')
                ->where('kpis.0.label', 'Personel aktif'));
    }

    public function test_project_admin_sees_pending_memo_created_by_other_user(): void
    {
        $project = $this->project('ADM-MEMO');
        $admin = $this->member($project, ProjectRole::ProjectAdmin);
        $creator = $this->member($project, ProjectRole::Inspector);
        $memo = $this->pendingMemo($project, $creator);
        $this->pendingApproval($project, $creator, $memo);

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('meta.role', 'project_admin')
                ->has('analysis.memo.recent', 1)
                ->where('analysis.memo.recent.0.id', $memo->id)
                ->where('analysis.memo.recent.0.approval_status', ApprovalStatus::Pending->value)
                ->where('analysis.memo.approval_queue.pending', 0));
    }

    public function test_project_head_sees_approval_queue_without_rejected_item(): void
    {
        $project = $this->project('HEAD-1');
        $user = $this->member($project, ProjectRole::ProjectHead);

        $this->actingAs($user)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('meta.role', 'project_head')
                ->where('attention_groups.0.id', 'T-C1')
                ->has('analysis.memo.approval_queue.items', 0)
                ->where('meta.tabs', ['sir', 'memo']));
    }

    public function test_project_head_memo_recent_only_contains_open_memos_not_in_attention(): void
    {
        $project = $this->project('MEMO-RECENT');
        $head = User::factory()->create([
            'job_title_level' => JobTitleLevel::ProjectLead->value,
            'leadership_role' => LeadershipRole::ProjectHead,
        ]);
        $project->users()->attach($head, [
            'role' => ProjectRole::ProjectHead->value,
            'position_title' => 'Kepala Proyek',
        ]);
        $submitter = $this->member($project, ProjectRole::Inspector);

        $pending = $this->pendingMemo($project, $submitter);
        $pending->forceFill([
            'document_number' => null,
            'status' => null,
            'issued_at' => null,
            'received_at' => null,
        ])->save();
        $this->pendingApproval($project, $submitter, $pending);

        Memo::factory()->create([
            'project_id' => $project->id,
            'inspection_id' => $pending->inspection_id,
            'document_number' => 'MEMO/TERLAMBAT/'.$project->code,
            'created_by' => $submitter->id,
            'issued_at' => now()->subDays(10)->toDateString(),
            'deadline_days' => 3,
            'status' => MemoStatus::Open,
        ]);

        $open = Memo::factory()->create([
            'project_id' => $project->id,
            'inspection_id' => $pending->inspection_id,
            'document_number' => 'MEMO/OPEN/'.$project->code,
            'created_by' => $submitter->id,
            'issued_at' => now()->toDateString(),
            'deadline_days' => 3,
            'status' => MemoStatus::Open,
        ]);

        $this->actingAs($head)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('attention_groups.0.items', 1)
                ->where('attention_groups.0.items.0.document_number', null)
                ->has('analysis.memo.recent', 1)
                ->where('analysis.memo.recent.0.id', $open->id)
                ->where('analysis.memo.recent.0.status', 'open')
                ->where('analysis.memo.recent.0.is_overdue', false));
    }

    public function test_project_head_attention_includes_decidable_pending_approvals_without_notification(): void
    {
        $project = $this->project('HEAD-ATT');
        $head = User::factory()->create([
            'job_title_level' => JobTitleLevel::ProjectLead->value,
            'leadership_role' => LeadershipRole::ProjectHead,
        ]);
        $project->users()->attach($head, [
            'role' => ProjectRole::ProjectHead->value,
            'position_title' => 'Kepala Proyek',
        ]);
        $submitter = $this->member($project, ProjectRole::Inspector);
        $memo = $this->pendingMemo($project, $submitter);
        $approval = $this->pendingApproval($project, $submitter, $memo);

        $this->actingAs($head)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('meta.role', 'project_head')
                ->where('attention_groups.0.id', 'T-C1')
                ->has('attention_groups.0.items', 1)
                ->where('attention_groups.0.items.0.kind', 'pending')
                ->where('attention_groups.0.items.0.route.name', 'approvals.show')
                ->where('attention_groups.0.items.0.route.parameters.approval', $approval->id));
    }

    public function test_dashboard_filters_are_passed_to_findings_drilldown(): void
    {
        $project = $this->project('DRILL-1');
        $user = $this->member($project, ProjectRole::Inspector);
        $category = InspectionCategory::create([
            'project_id' => $project->id,
            'name' => 'Kategori Drill',
        ]);
        $group = $project->inspectionGroups()->where('name', 'Umum')->firstOrFail();

        $this->inspection($project, $category, 'SIR/DRILL/1', InspectionStatus::Closed);

        $this->actingAs($user)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('home', [
                'period' => '30d',
                'group_scope' => 'all',
                'group_id' => $group->id,
                'category_id' => $category->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('meta.filters.group_id', (string) $group->id)
                ->where('meta.filters.category_id', (string) $category->id)
                ->where('kpis.0.route.parameters.category', (string) $category->id)
                ->where('kpis.5.id', 'M-29')
                ->where('kpis.5.route.parameters.receipt', 'pending'));

        $this->actingAs($user)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('findings.index', [
                'period' => '30d',
                'group_scope' => 'all',
                'group_id' => $group->id,
                'category' => $category->id,
                'status' => 'closed',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('findings/index')
                ->where('filters.period', '30d')
                ->where('filters.category', (string) $category->id)
                ->where('inspections.total', 1));
    }

    public function test_project_head_approval_metrics_use_decidable_submissions(): void
    {
        $project = $this->project('KPI-HEAD');
        $head = User::factory()->create([
            'job_title_level' => JobTitleLevel::ProjectLead->value,
            'leadership_role' => LeadershipRole::ProjectHead,
        ]);
        $project->users()->attach($head, [
            'role' => ProjectRole::ProjectHead->value,
            'position_title' => 'Kepala Proyek',
        ]);
        $submitter = $this->member($project, ProjectRole::Inspector);
        $memo = $this->pendingMemo($project, $submitter);
        $this->pendingApproval($project, $submitter, $memo);

        $this->actingAs($head)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('meta.role', 'project_head')
                ->where('kpis.5.id', 'M-25')
                ->where('kpis.5.value', 1)
                ->where('analysis.memo.approval_queue.pending', 1)
                ->has('analysis.memo.approval_queue.items', 1));
    }

    public function test_viewer_does_not_see_approval_metrics_or_notifications(): void
    {
        $project = $this->project('VIEW-DASH');
        $viewer = $this->member($project, ProjectRole::Viewer);
        $submitter = $this->member($project, ProjectRole::Inspector);
        $memo = $this->pendingMemo($project, $submitter);
        $this->pendingApproval($project, $submitter, $memo);
        $this->notification($viewer, $project->id);

        $this->actingAs($viewer)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('meta.role', 'viewer')
                ->has('kpis', 5)
                ->where('attention.pending', [])
                ->where('attention_groups.0.id', 'T-C1')
                ->where('attention_groups.0.items', [])
                ->where('analysis.memo.approval_queue.pending', 0)
                ->has('analysis.memo.approval_queue.items', 0));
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

    private function member(Project $project, ProjectRole $role): User
    {
        $user = User::factory()->create();
        $project->users()->attach($user, [
            'role' => $role->value,
            'position_title' => 'Posisi '.$role->value,
        ]);

        return $user;
    }

    private function inspection(
        Project $project,
        InspectionCategory $category,
        string $documentNumber,
        InspectionStatus $status,
    ): Inspection {
        $group = $project->inspectionGroups()->where('name', 'Umum')->firstOrFail();
        $creator = $project->users()->firstOrFail();

        return Inspection::create([
            'project_id' => $project->id,
            'document_number' => $documentNumber,
            'category_id' => $category->id,
            'group_id' => $group->id,
            'created_by' => $creator->id,
            'inspector_name' => $creator->name,
            'inspected_at' => now(),
            'work_area' => 'Area A',
            'description' => 'Temuan uji.',
            'status' => $status,
            'closed_at' => $status === InspectionStatus::Closed ? now() : null,
        ]);
    }

    private function pendingMemo(Project $project, User $creator): Memo
    {
        $category = InspectionCategory::create([
            'project_id' => $project->id,
            'name' => 'Kategori Pending',
        ]);
        $inspection = $this->inspection(
            $project,
            $category,
            'SIR/PENDING/'.$project->code,
            InspectionStatus::Open,
        );

        return Memo::factory()->create([
            'project_id' => $project->id,
            'inspection_id' => $inspection->id,
            'document_number' => 'MEMO/PENDING/'.$project->code,
            'created_by' => $creator->id,
            'issuer_name' => $creator->name,
            'approval_status' => ApprovalStatus::Pending,
        ]);
    }

    private function pendingApproval(Project $project, User $submitter, Memo $memo): Approval
    {
        return Approval::create([
            'project_id' => $project->id,
            'approvable_type' => $memo->getMorphClass(),
            'approvable_id' => $memo->id,
            'round' => 1,
            'status' => ApprovalDecision::Pending,
            'submitted_by' => $submitter->id,
            'submitted_at' => now(),
        ]);
    }

    private function notification(User $user, int $projectId): DatabaseNotification
    {
        return DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => 'test',
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->getKey(),
            'data' => [
                'event' => NotificationEvent::MemoSubmitted->value,
                'title' => 'Notifikasi',
                'body' => 'Perlu ditindaklanjuti.',
                'document_number' => 'MEMO/PENDING',
                'route_name' => 'approvals.index',
                'route_parameters' => [],
                'icon' => 'bell',
                'tone' => 'info',
            ],
            'project_id' => $projectId,
            'event' => NotificationEvent::MemoSubmitted->value,
            'subject_type' => 'memo',
            'subject_id' => 1,
        ]);
    }
}
