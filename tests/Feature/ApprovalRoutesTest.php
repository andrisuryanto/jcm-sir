<?php

namespace Tests\Feature;

use App\Actions\CreateMemoAction;
use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStatus;
use App\Enums\InspectionStatus;
use App\Enums\LeadershipRole;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Models\Approval;
use App\Models\ApprovalSetting;
use App\Models\Inspection;
use App\Models\InspectionCategory;
use App\Models\Memo;
use App\Models\MemoAspect;
use App\Models\Project;
use App\Models\User;
use App\Services\ActiveProjectService;
use App\Services\ApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ApprovalRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_approval_routes_drive_full_workflow_and_inbox(): void
    {
        $project = $this->project('APRRT01');
        $head = $this->member($project, 'NRHEADR01', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $inspector = $this->member($project, 'NRPINSR01', ProjectRole::Inspector, 4);
        $inspection = $this->inspection($project, $inspector, 'SIR/001/APRRT01/2026');
        $memo = $this->memo($inspector, $inspection, [
            'body' => '<p>Baris satu</p><p>Baris dua</p>',
            'instruction' => '<p>Instruksi <strong>utama</strong></p>',
        ]);

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('memos.submit', $memo), ['note' => 'Mohon ditinjau.'])
            ->assertRedirect(route('memos.show', $memo));

        $memo->refresh();
        $this->assertSame(ApprovalStatus::Pending, $memo->approval_status);

        $approval = Approval::query()->where('approvable_id', $memo->id)->latest('id')->firstOrFail();

        $this->actingAs($head)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('approvals.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pending_count', 1)
                ->has('approvals.data', 1)
                ->where('approvals.data.0.memo.id', $memo->id));

        $this->actingAs($head)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('approvals.show', $approval))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('approval.id', $approval->id)
                ->where('memo.body', '<p>Baris satu</p><p>Baris dua</p>')
                ->where('memo.instruction', '<p>Instruksi <strong>utama</strong></p>')
                ->where('preview_url', route('memos.pdf', [
                    'memo' => $memo,
                    'mode' => 'draft',
                    'preview' => true,
                ]))
                ->where('permissions.can_approve', true)
                ->where('permissions.can_reject', true));

        $this->actingAs($head)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('memos.approve', $memo))
            ->assertRedirect(route('memos.show', $memo));

        $memo->refresh();
        $approval->refresh();

        $this->assertSame(ApprovalStatus::Approved, $memo->approval_status);
        $this->assertNotNull($memo->document_number);
        $this->assertSame(ApprovalDecision::Approved, $approval->status);
        $this->assertNotNull($approval->verification_token);
    }

    public function test_approval_show_exposes_memo_photos(): void
    {
        Storage::fake('local');

        $project = $this->project('APRRT10');
        $head = $this->member($project, 'NRHEADR10', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $inspector = $this->member($project, 'NRPINSR10', ProjectRole::Inspector, 4);
        $inspection = $this->inspection($project, $inspector, 'SIR/001/APRRT10/2026');
        $memo = $this->memo($inspector, $inspection, [
            'photos' => [UploadedFile::fake()->image('bukti.jpg')],
        ]);
        $photo = $memo->photos()->firstOrFail();

        app(ApprovalService::class)->submit($inspector, $memo);
        $approval = Approval::query()->where('approvable_id', $memo->id)->latest('id')->firstOrFail();

        $this->actingAs($head)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('approvals.show', $approval))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('approvals/show')
                ->has('memo.photos', 1)
                ->where('memo.photos.0.id', $photo->id)
                ->where('memo.photos.0.url', route('memos.photo', $photo->id))
                ->where('memo.photos.0.original_name', 'bukti.jpg')
                ->where('memo.photos.0.from_sir', false));
    }

    public function test_verification_page_is_public_and_omits_memo_content(): void
    {
        $project = $this->project('APRRT02');
        $head = $this->member($project, 'NRHEADR02', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $inspector = $this->member($project, 'NRPINSR02', ProjectRole::Inspector, 4);
        $memo = $this->memo($inspector, $this->inspection($project, $inspector, 'SIR/001/APRRT02/2026'));
        $approvals = app(ApprovalService::class);

        $approvals->submit($inspector, $memo);
        $approval = $approvals->approve($head, $memo);

        $this->get(route('verification.show', $approval->verification_token))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('verification.document_number', $memo->fresh()->document_number)
                ->where('verification.project.code', $project->code)
                ->where('verification.approver.name', $head->name)
                ->missing('verification.body'));
    }

    public function test_memo_workflow_routes_enforce_roles_and_validation(): void
    {
        $project = $this->project('APRRT03');
        $head = $this->member($project, 'NRHEADR03', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $inspector = $this->member($project, 'NRPINSR03', ProjectRole::Inspector, 4);
        $memo = $this->memo($inspector, $this->inspection($project, $inspector, 'SIR/001/APRRT03/2026'));

        $this->actingAs($head)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('memos.submit', $memo))
            ->assertForbidden();

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('approvals.index'))
            ->assertForbidden();

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->put(route('memos.update', $memo), $this->payload(['body' => 'Draft direvisi.']))
            ->assertRedirect(route('memos.show', $memo));
        $this->assertSame('Draft direvisi.', $memo->fresh()->body);

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('memos.submit', $memo))
            ->assertRedirect();

        $this->actingAs($head)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('memos.reject', $memo), [])
            ->assertSessionHasErrors('decision_note');

        $this->actingAs($head)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('memos.reject', $memo), ['decision_note' => 'Perbaiki uraian.'])
            ->assertRedirect();
        $this->assertSame(ApprovalStatus::Rejected, $memo->fresh()->approval_status);

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('memos.submit', $memo))
            ->assertRedirect();

        $this->actingAs($head)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('memos.submission.cancel', $memo))
            ->assertForbidden();

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('memos.submission.cancel', $memo))
            ->assertRedirect();
        $this->assertSame(ApprovalStatus::Draft, $memo->fresh()->approval_status);
    }

    public function test_pdf_route_validates_final_mode_and_show_exposes_approval_state(): void
    {
        $project = $this->project('APRRT04');
        $head = $this->member($project, 'NRHEADR04', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $inspector = $this->member($project, 'NRPINSR04', ProjectRole::Inspector, 4);
        $inspection = $this->inspection($project, $inspector, 'SIR/001/APRRT04/2026');
        $draft = $this->memo($inspector, $inspection);
        $approved = $this->memo($inspector, $inspection);
        $approvals = app(ApprovalService::class);

        $approvals->submit($inspector, $approved);
        $approvals->approve($head, $approved);

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('memos.pdf', ['memo' => $approved, 'mode' => 'final']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('memos.pdf', ['memo' => $draft, 'mode' => 'final']))
            ->assertSessionHasErrors('mode');

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('memos.show', $draft))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('memos/show')
                ->where('memo.approval_status', 'draft')
                ->where('permissions.can_submit', true)
                ->has('approval.history'));
    }

    public function test_approval_setting_route_updates_toggle_and_blocks_without_eligible_head(): void
    {
        $project = $this->project('APRRT05');
        $admin = $this->member($project, 'NRADMR05', ProjectRole::ProjectAdmin, 4);

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->put(route('setup.approval.update', $project), [
                'is_required' => true,
                'approver_role' => ProjectRole::ProjectHead->value,
                'mode' => 'manage',
            ])
            ->assertSessionHasErrors('is_required');

        $this->member($project, 'NRHEADR05', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->put(route('setup.approval.update', $project), [
                'is_required' => false,
                'approver_role' => ProjectRole::ProjectHead->value,
                'mode' => 'manage',
            ])
            ->assertRedirect(route('projects.setup.edit', [
                'project' => $project,
                'tab' => 'approval',
            ]));

        $this->assertFalse(ApprovalSetting::isMemoRequired($project));
        $this->assertDatabaseHas('approval_settings', [
            'project_id' => $project->id,
            'document_type' => 'memo',
            'is_required' => false,
            'approver_role' => ProjectRole::ProjectHead->value,
        ]);
    }

    public function test_memo_index_separates_published_memos_from_drafts_and_submissions(): void
    {
        $project = $this->project('APRRT06');
        $head = $this->member($project, 'NRHEADR06', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $inspector = $this->member($project, 'NRPINSR06', ProjectRole::Inspector, 4);
        $inspection = $this->inspection($project, $inspector, 'SIR/001/APRRT06/2026');
        $draft = $this->memo($inspector, $inspection);
        $approved = $this->memo($inspector, $inspection);
        $approvals = app(ApprovalService::class);

        $approvals->submit($inspector, $approved);
        $approvals->approve($head, $approved);

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('memos.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('memos/index')
                ->where('filters.scope', 'published')
                ->where('counts.published', 1)
                ->where('counts.draft', 1)
                ->has('memos.data', 1)
                ->where('memos.data.0.id', $approved->id)
                ->where('memos.data.0.approval_status', 'approved'));

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('memos.index', ['scope' => 'draft']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.scope', 'draft')
                ->has('memos.data', 1)
                ->where('memos.data.0.id', $draft->id)
                ->where('memos.data.0.approval_status', 'draft'));
    }

    public function test_create_and_edit_pages_expose_approval_mode(): void
    {
        $project = $this->project('APRRT07');
        $inspector = $this->member($project, 'NRPINSR07', ProjectRole::Inspector, 4);
        $inspection = $this->inspection($project, $inspector, 'SIR/001/APRRT07/2026');
        $draft = $this->memo($inspector, $inspection);
        $session = [ActiveProjectService::SESSION_KEY => $project->id];

        $this->actingAs($inspector)
            ->withSession($session)
            ->get(route('memos.create', ['inspection' => $inspection->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('memos/create')
                ->where('approval_required', true)
                ->where('memo', null));

        $this->actingAs($inspector)
            ->withSession($session)
            ->get(route('memos.edit', $draft))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('memos/create')
                ->where('approval_required', true)
                ->where('memo.id', $draft->id)
                ->where('memo.approval_status', 'draft'));
    }

    public function test_memo_store_can_create_and_submit_with_intent(): void
    {
        $project = $this->project('APRRT08');
        $this->member($project, 'NRHEADR08', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $inspector = $this->member($project, 'NRPINSR08', ProjectRole::Inspector, 4);
        $inspection = $this->inspection($project, $inspector, 'SIR/001/APRRT08/2026');

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('memos.store'), $this->payload([
                'inspection_id' => $inspection->id,
                'intent' => 'submit',
            ]))
            ->assertRedirect();

        $memo = Memo::query()->firstOrFail();

        $this->assertSame(ApprovalStatus::Pending, $memo->approval_status);
        $this->assertNull($memo->document_number);
        $this->assertDatabaseHas('approvals', [
            'approvable_id' => $memo->id,
            'status' => ApprovalDecision::Pending->value,
            'round' => 1,
        ]);
    }

    public function test_pending_approval_count_is_shared_for_eligible_project_head(): void
    {
        $project = $this->project('APRRT09');
        $head = $this->member($project, 'NRHEADR09', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $inspector = $this->member($project, 'NRPINSR09', ProjectRole::Inspector, 4);
        $memo = $this->memo($inspector, $this->inspection($project, $inspector, 'SIR/001/APRRT09/2026'));

        app(ApprovalService::class)->submit($inspector, $memo);
        $session = [ActiveProjectService::SESSION_KEY => $project->id];

        $this->actingAs($head)
            ->withSession($session)
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pending_approvals_count', 1));

        $this->actingAs($inspector)
            ->withSession($session)
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pending_approvals_count', 0));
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

    private function member(
        Project $project,
        string $nrp,
        ProjectRole $role,
        int $level,
        ?LeadershipRole $leadershipRole = null,
    ): User {
        $user = User::factory()->create([
            'nrp' => $nrp,
            'job_title_level' => $level,
            'leadership_role' => $leadershipRole,
        ]);

        $project->users()->attach($user, [
            'role' => $role->value,
            'position_title' => 'Posisi '.$role->value,
        ]);

        return $user;
    }

    private function inspection(Project $project, User $creator, string $number): Inspection
    {
        $category = InspectionCategory::firstOrCreate([
            'project_id' => $project->id,
            'name' => 'Struktur',
        ]);

        return Inspection::create([
            'project_id' => $project->id,
            'document_number' => $number,
            'category_id' => $category->id,
            'group_id' => $project->inspectionGroups()->where('name', 'Umum')->firstOrFail()->id,
            'created_by' => $creator->id,
            'inspector_name' => $creator->name,
            'inspected_at' => now(),
            'work_area' => 'Area A',
            'description' => 'Temuan',
            'follow_up' => 'Perbaiki',
            'status' => InspectionStatus::Open->value,
        ]);
    }

    /** @param array<string, mixed> $overrides */
    private function memo(User $creator, Inspection $inspection, array $overrides = []): Memo
    {
        return app(CreateMemoAction::class)->execute($creator, $inspection, $this->payload($overrides));
    }

    /** @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'aspect_id' => MemoAspect::query()->firstOrFail()->id,
            'addressee' => 'PT Kontraktor',
            'work_name' => 'Pekerjaan Struktur',
            'work_area' => 'Area A',
            'body' => 'Isi memo',
            'instruction' => 'Instruksi',
            'cc' => [],
            'deadline_days' => 3,
            'issued_at' => now()->toDateString(),
        ], $overrides);
    }
}
