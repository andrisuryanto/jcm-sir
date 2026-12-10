<?php

namespace Tests\Feature;

use App\Actions\CloseMemoAction;
use App\Actions\CreateMemoAction;
use App\Actions\MarkMemoReceivedAction;
use App\Enums\ApprovalStatus;
use App\Enums\InspectionStatus;
use App\Enums\JobTitleLevel;
use App\Enums\LeadershipRole;
use App\Enums\MemoPhotoType;
use App\Enums\MemoStatus;
use App\Enums\PhotoType;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\SystemRole;
use App\Models\ApprovalSetting;
use App\Models\Inspection;
use App\Models\InspectionCategory;
use App\Models\InspectionPhoto;
use App\Models\Memo;
use App\Models\MemoAspect;
use App\Models\MemoPhoto;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkArea;
use App\Models\WorkPackage;
use App\Services\ActiveProjectService;
use App\Services\ApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MemoWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_memo_can_be_created_from_open_sir_with_reused_photo_and_status_log(): void
    {
        $project = $this->project('MEMCREATE');
        $inspector = $this->member($project, 'NRPMEMCREATE1', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $inspector);
        $sourcePhoto = $this->sirPhoto($inspection, $inspector);

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('memos.store'), $this->payload($inspection, [
                'source_photo_ids' => [$sourcePhoto->id],
                'photos' => [UploadedFile::fake()->image('tambahan.jpg')],
                'captions' => ['Foto tambahan'],
            ]))
            ->assertRedirect();

        $memo = Memo::query()->firstOrFail();
        $this->assertSame('MEMO/001/MEMCREATE/'.now()->year, $memo->document_number);
        $this->assertSame(MemoStatus::Open, $memo->status);
        $this->assertSame($inspector->name, $memo->issuer_name);
        $this->assertSame('Personel', $memo->issuer_position);
        $this->assertSame($inspection->id, $memo->inspection_id);
        $this->assertSame(3, $memo->deadline_days);
        $this->assertSame(['Owner', 'PM'], $memo->cc);

        $this->assertDatabaseHas('memo_photos', [
            'memo_id' => $memo->id,
            'source_photo_id' => $sourcePhoto->id,
            'path' => $sourcePhoto->path,
            'type' => MemoPhotoType::Documentation->value,
        ]);
        $this->assertDatabaseHas('memo_photos', [
            'memo_id' => $memo->id,
            'source_photo_id' => null,
            'caption' => 'Foto tambahan',
        ]);
        $this->assertDatabaseHas('memo_status_logs', [
            'memo_id' => $memo->id,
            'from_status' => null,
            'to_status' => MemoStatus::Open->value,
        ]);
        $this->assertDatabaseHas('document_sequences', [
            'project_id' => $project->id,
            'document_type' => 'memo',
            'last_number' => 1,
        ]);
    }

    public function test_memo_can_store_multiple_aspects(): void
    {
        $project = $this->project('MEMMULTI');
        $inspector = $this->member($project, 'NRPMMULTI001', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $inspector);
        $first = $project->aspects()->orderBy('sort_order')->firstOrFail();
        $second = MemoAspect::create([
            'project_id' => $project->id,
            'name' => 'Metode',
            'sort_order' => 2,
        ]);

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('memos.store'), $this->payload($inspection, [
                'aspect_ids' => [$first->id, $second->id],
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $memo = Memo::query()->latest('id')->firstOrFail();

        $this->assertSame($first->id, $memo->aspect_id);
        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            $memo->aspects()->pluck('memo_aspects.id')->all(),
        );
        $this->assertDatabaseHas('memo_aspect_assignments', [
            'memo_id' => $memo->id,
            'aspect_id' => $first->id,
        ]);
        $this->assertDatabaseHas('memo_aspect_assignments', [
            'memo_id' => $memo->id,
            'aspect_id' => $second->id,
        ]);
    }

    public function test_memo_create_page_receives_work_name_from_sir(): void
    {
        $project = $this->project('MEMWORKNAME');
        $inspector = $this->member($project, 'NRPMEMWORKNAME1', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $inspector);

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('memos.create', ['inspection' => $inspection->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('memos/create')
                ->where('inspection.work_name', 'Pekerjaan Struktur')
                ->where('inspection.work_area', 'Area A'));
    }

    public function test_sir_detail_handles_draft_memo_without_status(): void
    {
        $project = $this->project('SIRDRAFT');
        $actor = $this->member($project, 'NRPSIRDRAFT01', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $actor);
        $memo = app(CreateMemoAction::class)->execute($actor, $inspection, $this->payload($inspection));

        DB::table('memos')
            ->where('id', $memo->id)
            ->update([
                'document_number' => null,
                'status' => null,
            ]);

        $this->actingAs($actor)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('findings.show', $inspection))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('findings/show')
                ->where('memos.0.id', $memo->id)
                ->where('memos.0.status', null));
    }

    public function test_memo_index_shows_issuer_for_cm_and_project_admin(): void
    {
        foreach ([ProjectRole::Coordinator, ProjectRole::ProjectHead, ProjectRole::ProjectAdmin] as $index => $role) {
            $project = $this->project('ISSUER'.$index.strtoupper($role->value));
            $issuer = $this->member($project, 'NRPISSUER'.$index.'IS', ProjectRole::Inspector);
            $viewer = $this->member($project, 'NRPISSUER'.$index.'VW', $role);
            $inspection = $this->inspection($project, $issuer);
            app(CreateMemoAction::class)->execute($issuer, $inspection, $this->payload($inspection));

            $this->actingAs($viewer)
                ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
                ->get(route('memos.index'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('memos/index')
                    ->where('show_issuer', true)
                    ->where('memos.data.0.issuer_name', $issuer->name)
                    ->where('memos.data.0.issuer_position', 'Personel'));
        }
    }

    public function test_project_head_sees_approve_and_reject_permissions_on_memo_detail(): void
    {
        $project = $this->project('APPROVEVIEW');
        ApprovalSetting::where('project_id', $project->id)
            ->where('document_type', 'memo')
            ->update(['is_required' => true]);
        $creator = $this->member($project, 'NRPAPPROVECREATOR', ProjectRole::Inspector);
        $head = $this->member($project, 'NRPAPPROVEHEAD', ProjectRole::ProjectHead);
        $head->forceFill([
            'job_title_level' => JobTitleLevel::ProjectLead->value,
            'leadership_role' => LeadershipRole::ProjectHead->value,
        ])->save();
        $inspection = $this->inspection($project, $creator);
        $memo = app(CreateMemoAction::class)->execute($creator, $inspection, $this->payload($inspection));
        app(ApprovalService::class)->submit($creator, $memo);

        $this->actingAs($head)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('memos.show', $memo))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('memos/show')
                ->where('permissions.can_approve', true)
                ->where('permissions.can_reject', true));
    }

    public function test_draft_filter_only_returns_memos_with_draft_approval_status(): void
    {
        $project = $this->project('DRAFTFILTER');
        ApprovalSetting::where('project_id', $project->id)
            ->where('document_type', 'memo')
            ->update(['is_required' => true]);
        $creator = $this->member($project, 'NRPDRAFTFILTER', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $creator);

        $draft = app(CreateMemoAction::class)->execute($creator, $inspection, $this->payload($inspection));
        $pending = app(CreateMemoAction::class)->execute($creator, $inspection, $this->payload($inspection));
        app(ApprovalService::class)->submit($creator, $pending);

        $this->actingAs($creator)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('memos.index', ['scope' => 'draft', 'status' => 'draft']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('memos.total', 1)
                ->where('memos.data.0.id', $draft->id)
                ->where('memos.data.0.approval_status', 'draft'));
    }

    public function test_due_soon_marker_covers_h_three_through_deadline_day(): void
    {
        $project = $this->project('DUESOON');
        $actor = $this->member($project, 'NRPDUESOON01', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $actor);

        $threeDays = app(CreateMemoAction::class)->execute($actor, $inspection, $this->payload($inspection, [
            'issued_at' => now()->toDateString(),
            'deadline_days' => 3,
        ]));
        $fourDays = app(CreateMemoAction::class)->execute($actor, $inspection, $this->payload($inspection, [
            'issued_at' => now()->toDateString(),
            'deadline_days' => 4,
        ]));
        $overdue = app(CreateMemoAction::class)->execute($actor, $inspection, $this->payload($inspection, [
            'issued_at' => now()->subDays(4)->toDateString(),
            'deadline_days' => 3,
        ]));
        $dueToday = app(CreateMemoAction::class)->execute($actor, $inspection, $this->payload($inspection, [
            'issued_at' => now()->subDays(3)->toDateString(),
            'deadline_days' => 3,
        ]));

        $this->assertTrue($threeDays->fresh()->isDueSoon());
        $this->assertFalse($fourDays->fresh()->isDueSoon());
        $this->assertFalse($overdue->fresh()->isDueSoon());
        $this->assertTrue($dueToday->fresh()->isDueSoon());

        $this->assertFalse($dueToday->fresh()->isOverdue());
        $this->assertTrue($overdue->fresh()->isOverdue());

        $this->actingAs($actor)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('memos.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('memos/index')
                ->where('memos.data', function ($data) use ($threeDays, $fourDays, $overdue, $dueToday): bool {
                    $rows = collect($data)->keyBy('id');

                    return $rows[$dueToday->id]['is_due_soon'] === true
                        && $rows[$overdue->id]['is_due_soon'] === false
                        && $rows[$fourDays->id]['is_due_soon'] === false
                        && $rows[$threeDays->id]['is_due_soon'] === true;
                }));

        $this->actingAs($actor)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('memos.show', $dueToday))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('memos/show')
                ->where('memo.is_due_soon', true));
    }

    public function test_memo_store_persists_cc_and_computes_deadline_before_approval(): void
    {
        $project = $this->project('MEMCCDEADLINE');
        ApprovalSetting::where('project_id', $project->id)
            ->where('document_type', 'memo')
            ->update(['is_required' => true]);
        $creator = $this->member($project, 'NRPMEMCCDEADLINE', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $creator);
        $expectedDeadline = now()->addDays(8)->toDateString();

        $this->actingAs($creator)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('memos.store'), $this->payload($inspection, [
                'intent' => 'draft',
                'cc' => ['Owner', 'PM'],
                'deadline_days' => 8,
            ]))
            ->assertRedirect();

        $memo = Memo::query()->latest('id')->firstOrFail();

        $this->assertSame(['Owner', 'PM'], $memo->cc);
        $this->assertNull($memo->issued_at);

        $this->actingAs($creator)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('memos.index', ['scope' => 'draft']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('memos.data.0.deadline_at', $expectedDeadline));

        $this->actingAs($creator)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('memos.show', $memo))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('memos/show')
                ->where('memo.cc', ['Owner', 'PM'])
                ->where('memo.deadline_at', $expectedDeadline));
    }

    public function test_rejected_memo_can_be_revised_with_full_form_payload(): void
    {
        $project = $this->project('MEMREVISION');
        ApprovalSetting::where('project_id', $project->id)
            ->where('document_type', 'memo')
            ->update(['is_required' => true]);
        $creator = $this->member($project, 'NRPMEMREVISION', ProjectRole::Inspector);
        $head = $this->member($project, 'NRPREVISIONHEAD', ProjectRole::ProjectHead);
        $head->forceFill([
            'job_title_level' => JobTitleLevel::ProjectLead->value,
            'leadership_role' => LeadershipRole::ProjectHead->value,
        ])->save();
        $inspection = $this->inspection($project, $creator);
        $memo = app(CreateMemoAction::class)->execute($creator, $inspection, $this->payload($inspection, [
            'body' => 'Uraian asli memo.',
            'instruction' => 'Instruksi asli memo.',
        ]));
        app(ApprovalService::class)->submit($creator, $memo);
        app(ApprovalService::class)->reject($head, $memo, 'Perbaiki uraian.');

        $this->actingAs($creator)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('memos.edit', $memo))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('memos/create')
                ->where('memo.id', $memo->id)
                ->where('memo.aspect_ids', [$memo->aspect_id])
                ->where('memo.addressee', 'PT Kontraktor')
                ->where('memo.work_area', $inspection->work_area)
                ->where('memo.body', 'Uraian asli memo.')
                ->where('memo.instruction', 'Instruksi asli memo.')
                ->where('memo.deadline_days', 3));

        $this->actingAs($creator)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->put(route('memos.update', $memo), $this->payload($inspection, [
                'intent' => 'draft',
                'work_package_id' => (string) $inspection->work_package_id,
                'work_name' => $inspection->work_name,
                'body' => 'Uraian hasil revisi.',
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('memos.show', $memo));

        $this->assertSame('Uraian hasil revisi.', $memo->fresh()->body);
        $this->assertSame(ApprovalStatus::Rejected, $memo->fresh()->approval_status);
    }

    public function test_memo_update_accepts_method_spoofed_form_payload(): void
    {
        $project = $this->project('MEMSPOOF');
        ApprovalSetting::where('project_id', $project->id)
            ->where('document_type', 'memo')
            ->update(['is_required' => true]);
        $creator = $this->member($project, 'NRPMEMSPOOF', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $creator);
        $memo = app(CreateMemoAction::class)->execute($creator, $inspection, $this->payload($inspection));

        $this->actingAs($creator)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('memos.update', $memo), array_merge(
                ['_method' => 'put'],
                $this->payload($inspection, [
                    'intent' => 'draft',
                    'work_package_id' => (string) $inspection->work_package_id,
                    'work_name' => $inspection->work_name,
                    'body' => 'Uraian via FormData.',
                ]),
            ))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('memos.show', $memo));

        $this->assertSame('Uraian via FormData.', $memo->fresh()->body);
    }

    public function test_memo_index_hides_issuer_for_inspector_and_viewer(): void
    {
        foreach ([ProjectRole::Inspector, ProjectRole::Viewer] as $index => $role) {
            $project = $this->project('NOISSUER'.$index);
            $actor = $this->member($project, 'NRPNOSUER'.$index, $role);
            $inspection = $this->inspection($project, $actor);

            $this->actingAs($actor)
                ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
                ->get(route('memos.index'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('memos/index')
                    ->where('show_issuer', false));
        }
    }

    public function test_memo_cannot_be_created_from_closed_sir(): void
    {
        $project = $this->project('MEMCLOSED');
        $inspector = $this->member($project, 'NRPMEMCLOSED1', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $inspector, InspectionStatus::Closed);

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('memos.store'), $this->payload($inspection))
            ->assertSessionHasErrors('inspection_id');

        $this->assertSame(0, Memo::query()->count());
    }

    public function test_document_creators_can_create_memo_but_viewer_cannot(): void
    {
        foreach ([ProjectRole::Coordinator, ProjectRole::Inspector] as $index => $role) {
            $project = $this->project('ROLE'.strtoupper($role->value));
            $actor = $this->member($project, 'NRPROLE'.str_pad((string) $index, 2, '0', STR_PAD_LEFT), $role);
            $inspection = $this->inspection($project, $actor);

            $this->actingAs($actor)
                ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
                ->post(route('memos.store'), $this->payload($inspection))
                ->assertRedirect();

            $this->assertSame(1, $project->memos()->count());
        }

        $adminProject = $this->project('ROLEADMIN');
        $admin = $this->member($adminProject, 'NRPROLEADM', ProjectRole::ProjectAdmin);
        $adminInspection = $this->inspection($adminProject, $admin);

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $adminProject->id])
            ->post(route('memos.store'), $this->payload($adminInspection))
            ->assertForbidden();

        $this->assertSame(0, $adminProject->memos()->count());

        $viewerProject = $this->project('ROLEVIEWER');
        $viewer = $this->member($viewerProject, 'NRPVIEWER01', ProjectRole::Viewer);
        $viewerInspection = $this->inspection($viewerProject, $viewer);

        $this->actingAs($viewer)
            ->withSession([ActiveProjectService::SESSION_KEY => $viewerProject->id])
            ->post(route('memos.store'), $this->payload($viewerInspection))
            ->assertForbidden();

        $this->assertSame(0, $viewerProject->memos()->count());
    }

    public function test_document_creator_can_add_aspect_directly_from_memo_form(): void
    {
        $project = $this->project('MEMASPECT');
        $inspector = $this->member($project, 'NRPMEMASPECT01', ProjectRole::Inspector);

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->postJson(route('memos.aspects.store'), ['name' => 'Metode'])
            ->assertCreated()
            ->assertJsonPath('aspect.name', 'Metode');

        $aspect = $project->aspects()->where('name', 'Metode')->firstOrFail();
        $this->assertTrue($aspect->is_active);
        $this->assertSame(1, $aspect->sort_order);
    }

    public function test_memo_aspect_name_must_be_unique_within_project(): void
    {
        $project = $this->project('MEMASPDUP');
        $inspector = $this->member($project, 'NRPMEMASPDUP01', ProjectRole::Inspector);

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->postJson(route('memos.aspects.store'), ['name' => 'Material'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->assertSame(1, $project->aspects()->count());
    }

    public function test_viewer_cannot_add_memo_aspect(): void
    {
        $project = $this->project('MEMASPVIEW');
        $viewer = $this->member($project, 'NRPMEMASPVIEW01', ProjectRole::Viewer);

        $this->actingAs($viewer)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->postJson(route('memos.aspects.store'), ['name' => 'Metode'])
            ->assertForbidden();

        $this->assertSame(1, $project->aspects()->count());
    }

    public function test_setup_and_archived_projects_cannot_create_memo(): void
    {
        foreach ([ProjectStatus::Setup, ProjectStatus::Archived] as $index => $status) {
            $project = $this->project('BP10'.$index, $status);
            $admin = $this->member($project, 'NRPBP10'.$index.'ADM', ProjectRole::ProjectAdmin);
            $inspection = $this->inspection($project, $admin);

            $this->actingAs($admin)
                ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
                ->post(route('memos.store'), $this->payload($inspection))
                ->assertRedirect(route('projects.select'));

            $this->assertSame(0, $project->memos()->count());
        }
    }

    public function test_memo_cannot_reference_sir_from_other_project(): void
    {
        $activeProject = $this->project('OTHERACT');
        $otherProject = $this->project('OTHERSRC');
        $actor = $this->member($activeProject, 'NRPOTHER01', ProjectRole::Inspector);
        $this->member($otherProject, 'NRPOTHER02', ProjectRole::Inspector);
        $inspection = $this->inspection($otherProject, $actor);

        $this->actingAs($actor)
            ->withSession([ActiveProjectService::SESSION_KEY => $activeProject->id])
            ->post(route('memos.store'), $this->payload($inspection))
            ->assertSessionHasErrors('inspection_id');
    }

    public function test_overdue_filter_uses_received_at_then_issued_at(): void
    {
        $project = $this->project('OVERDUE');
        $actor = $this->member($project, 'NRPOVERDUE01', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $actor);

        $lateMemo = app(CreateMemoAction::class)->execute($actor, $inspection, $this->payload($inspection, [
            'issued_at' => now()->subDays(10)->toDateString(),
        ]));
        $freshMemo = app(CreateMemoAction::class)->execute($actor, $inspection, $this->payload($inspection));

        app(MarkMemoReceivedAction::class)->execute($actor, $freshMemo, now()->toDateString());

        $this->assertTrue($lateMemo->fresh()->isOverdue());
        $this->assertFalse($freshMemo->fresh()->isOverdue());

        $this->actingAs($actor)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('memos.index', ['status' => 'overdue']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('memos/index')
                ->where('memos.total', 1)
                ->where('memos.data.0.id', $lateMemo->id));
    }

    public function test_receipt_filter_only_returns_open_memos_without_received_confirmation(): void
    {
        $project = $this->project('RECEIPTFLT');
        $actor = $this->member($project, 'NRPRECEIPTFLT1', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $actor);

        $pending = app(CreateMemoAction::class)->execute($actor, $inspection, $this->payload($inspection));
        $received = app(CreateMemoAction::class)->execute($actor, $inspection, $this->payload($inspection));
        app(MarkMemoReceivedAction::class)->execute($actor, $received, now()->toDateString());

        $this->actingAs($actor)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('memos.index', ['receipt' => 'pending']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('memos/index')
                ->where('filters.receipt', 'pending')
                ->where('memos.total', 1)
                ->where('memos.data.0.id', $pending->id));
    }

    public function test_mark_received_changes_deadline_and_writes_log(): void
    {
        $project = $this->project('RECEIVED');
        $actor = $this->member($project, 'NRPRECEIVED01', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $actor);
        $memo = app(CreateMemoAction::class)->execute($actor, $inspection, $this->payload($inspection));

        $this->actingAs($actor)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('memos.received', $memo), ['received_at' => now()->subDays(2)->toDateString()])
            ->assertRedirect();

        $memo->refresh();
        $this->assertSame(now()->subDays(2)->toDateString(), $memo->received_at->toDateString());
        $this->assertSame(now()->addDays(1)->toDateString(), $memo->deadlineAt()->toDateString());
        $this->assertDatabaseHas('memo_status_logs', [
            'memo_id' => $memo->id,
            'to_status' => MemoStatus::Open->value,
        ]);

        $this->get(route('memos.show', $memo))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('permissions.can_mark_received', false)
                ->where('permissions.can_close', true));

        $this->post(route('memos.received', $memo), ['received_at' => now()->toDateString()])
            ->assertForbidden();

        try {
            app(MarkMemoReceivedAction::class)->execute($actor, $memo, now()->toDateString());
            $this->fail('Memo yang sudah diterima tidak boleh ditandai diterima ulang.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('received_at', $exception->errors());
        }
    }

    public function test_memo_receipt_indicator_and_h_plus_one_reminder_are_exposed(): void
    {
        $project = $this->project('RECEIPTUI');
        $actor = $this->member($project, 'NRPRECEIPTUI01', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $actor);
        $fresh = app(CreateMemoAction::class)->execute($actor, $inspection, $this->payload($inspection, [
            'issued_at' => now()->toDateString(),
        ]));
        $older = app(CreateMemoAction::class)->execute($actor, $inspection, $this->payload($inspection, [
            'issued_at' => now()->subDay()->toDateString(),
        ]));

        $this->assertTrue($fresh->needsReceiptConfirmation());
        $this->assertFalse($fresh->needsReceiptReminder());
        $this->assertTrue($older->needsReceiptReminder());

        $this->actingAs($actor)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('memos.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('memos/index')
                ->where('memos.data.0.id', $fresh->id)
                ->where('memos.data.0.needs_receipt_confirmation', true)
                ->where('memos.data.0.needs_receipt_reminder', false)
                ->where('memos.data.1.id', $older->id)
                ->where('memos.data.1.needs_receipt_reminder', true));

        $this->get(route('memos.show', $older))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('memos/show')
                ->where('memo.needs_receipt_confirmation', true)
                ->where('memo.needs_receipt_reminder', true));

        app(MarkMemoReceivedAction::class)->execute($actor, $older, now()->toDateString());

        $this->assertFalse($older->fresh()->needsReceiptConfirmation());
        $this->assertFalse($older->fresh()->needsReceiptReminder());

        $this->get(route('memos.show', $older))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('memo.needs_receipt_confirmation', false)
                ->where('memo.needs_receipt_reminder', false));
    }

    public function test_memo_must_be_marked_received_before_closing(): void
    {
        $project = $this->project('CLOSEGATE');
        $actor = $this->member($project, 'NRPCLOSEGATE01', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $actor);
        $memo = app(CreateMemoAction::class)->execute($actor, $inspection, $this->payload($inspection));

        $this->actingAs($actor)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('memos.show', $memo))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('permissions.can_mark_received', true)
                ->where('permissions.can_close', false));

        $this->post(route('memos.close', $memo), [
            'closing_note' => 'Selesai',
            'evidence' => [UploadedFile::fake()->image('bukti.jpg')],
        ])->assertForbidden();

        try {
            app(CloseMemoAction::class)->execute($actor, $memo, [
                'closing_note' => 'Selesai',
                'evidence' => [UploadedFile::fake()->image('bukti-langsung.jpg')],
            ]);
            $this->fail('Menutup memo sebelum ditandai diterima harus ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('received_at', $exception->errors());
        }

        $this->assertSame(MemoStatus::Open, $memo->fresh()->status);

        app(MarkMemoReceivedAction::class)->execute($actor, $memo, now()->toDateString());

        $this->get(route('memos.show', $memo))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('permissions.can_close', true));
    }

    public function test_closing_memo_requires_evidence_photo(): void
    {
        $project = $this->project('EVIDENCE');
        $actor = $this->member($project, 'NRPEVIDENCE01', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $actor);
        $memo = app(CreateMemoAction::class)->execute($actor, $inspection, $this->payload($inspection));

        app(MarkMemoReceivedAction::class)->execute($actor, $memo, now()->toDateString());

        $this->actingAs($actor)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('memos.close', $memo), ['closing_note' => 'Selesai'])
            ->assertSessionHasErrors('evidence');

        $this->assertSame(MemoStatus::Open, $memo->fresh()->status);
    }

    public function test_closing_all_memos_can_close_sir_without_duplicating_evidence_file(): void
    {
        $project = $this->project('CLOSESIR');
        $actor = $this->member($project, 'NRPCLOSESIR01', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $actor);
        $first = app(CreateMemoAction::class)->execute($actor, $inspection, $this->payload($inspection));
        $second = app(CreateMemoAction::class)->execute($actor, $inspection, $this->payload($inspection));

        app(MarkMemoReceivedAction::class)->execute($actor, $first, now()->toDateString());
        app(MarkMemoReceivedAction::class)->execute($actor, $second, now()->toDateString());

        app(CloseMemoAction::class)->execute($actor, $first, [
            'evidence' => [UploadedFile::fake()->image('bukti-1.jpg')],
        ]);

        $this->assertSame(InspectionStatus::Open, $inspection->fresh()->status);

        $result = app(CloseMemoAction::class)->execute($actor, $second, [
            'closing_note' => 'Perbaikan selesai',
            'close_inspection' => true,
            'evidence' => [UploadedFile::fake()->image('bukti-2.jpg')],
        ]);

        $this->assertTrue($result['inspection_closed']);
        $this->assertSame(InspectionStatus::Closed, $inspection->fresh()->status);
        $this->assertSame(1, $inspection->photos()->where('type', PhotoType::Closing->value)->count());
        $this->assertSame(2, MemoPhoto::query()->where('type', MemoPhotoType::Evidence->value)->count());

        $evidencePath = MemoPhoto::query()
            ->where('memo_id', $second->id)
            ->where('type', MemoPhotoType::Evidence->value)
            ->value('path');
        $this->assertTrue(InspectionPhoto::query()
            ->where('inspection_id', $inspection->id)
            ->where('path', $evidencePath)
            ->where('type', PhotoType::Closing->value)
            ->exists());
        $this->assertTrue(Storage::disk('local')->exists($evidencePath));
    }

    public function test_sir_cannot_be_closed_while_sibling_memo_is_still_open(): void
    {
        $project = $this->project('SIRGUARD');
        $actor = $this->member($project, 'NRPSIRGUARD01', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $actor);
        $first = app(CreateMemoAction::class)->execute($actor, $inspection, $this->payload($inspection));
        app(CreateMemoAction::class)->execute($actor, $inspection, $this->payload($inspection));

        app(MarkMemoReceivedAction::class)->execute($actor, $first, now()->toDateString());

        try {
            app(CloseMemoAction::class)->execute($actor, $first, [
                'close_inspection' => true,
                'evidence' => [UploadedFile::fake()->image('bukti.jpg')],
            ]);
            $this->fail('Menutup SIR dengan memo lain masih Open harus ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('close_inspection', $exception->errors());
        }

        $this->assertSame(MemoStatus::Open, $first->fresh()->status);
        $this->assertSame(InspectionStatus::Open, $inspection->fresh()->status);
    }

    public function test_memo_photo_can_only_be_streamed_by_project_member(): void
    {
        $project = $this->project('PHOTOACC');
        $actor = $this->member($project, 'NRPPHOTOACC01', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $actor);
        $memo = app(CreateMemoAction::class)->execute($actor, $inspection, $this->payload($inspection, [
            'photos' => [UploadedFile::fake()->image('rahasia.jpg')],
        ]));
        $photo = $memo->photos()->firstOrFail();

        $otherProject = $this->project('PHOTOOTH');
        $outsider = $this->member($otherProject, 'NRPPHOTOOTH01', ProjectRole::Inspector);

        $this->actingAs($outsider)
            ->withSession([ActiveProjectService::SESSION_KEY => $otherProject->id])
            ->get(route('memos.photo', $photo))
            ->assertForbidden();

        $this->actingAs($actor)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('memos.photo', $photo))
            ->assertOk();
    }

    private function project(string $code, ProjectStatus $status = ProjectStatus::Active): Project
    {
        $project = Project::create([
            'code' => $code,
            'name' => 'Proyek '.$code,
            'status' => $status,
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
        InspectionStatus $status = InspectionStatus::Open,
    ): Inspection {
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
            'name' => 'Area A',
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
            'status' => $status->value,
        ]);
    }

    private function sirPhoto(Inspection $inspection, User $actor): InspectionPhoto
    {
        $file = UploadedFile::fake()->image('sir.jpg');
        $path = $file->store("inspections/{$inspection->id}", 'local');

        return InspectionPhoto::create([
            'inspection_id' => $inspection->id,
            'type' => PhotoType::Finding->value,
            'disk' => 'local',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'caption' => 'Foto temuan',
            'uploaded_by' => $actor->id,
        ]);
    }

    /** @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function payload(Inspection $inspection, array $overrides = []): array
    {
        $aspect = MemoAspect::query()
            ->where('project_id', $inspection->project_id)
            ->firstOrFail();

        return array_merge([
            'inspection_id' => $inspection->id,
            'aspect_id' => $aspect->id,
            'addressee' => 'PT Kontraktor',
            'attention_to' => 'Site Manager',
            'work_name' => 'Pekerjaan Struktural',
            'work_area' => $inspection->work_area,
            'body' => $inspection->description,
            'instruction' => $inspection->follow_up,
            'cc' => ['Owner', 'PM'],
            'deadline_days' => 3,
            'issued_at' => now()->toDateString(),
        ], $overrides);
    }
}
