<?php

namespace Tests\Feature;

use App\Actions\CreateMemoAction;
use App\Actions\UpdateMemoAction;
use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStatus;
use App\Enums\InspectionStatus;
use App\Enums\JobTitleLevel;
use App\Enums\LeadershipRole;
use App\Enums\MemoStatus;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\SystemRole;
use App\Models\Inspection;
use App\Models\InspectionCategory;
use App\Models\Memo;
use App\Models\MemoAspect;
use App\Models\Project;
use App\Models\User;
use App\Services\ActiveProjectService;
use App\Services\ApprovalService;
use App\Services\MemoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_submitted_and_approved_publishes_memo_with_number_and_timestamp(): void
    {
        $project = $this->project('APRWF01');
        $head = $this->member($project, 'NRHEAD01', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $inspector = $this->member($project, 'NRPINS01', ProjectRole::Inspector, 4);
        $inspection = $this->inspection($project, $inspector, 'SIR/001/APRWF01/2026');
        $approvals = app(ApprovalService::class);

        $memo = app(CreateMemoAction::class)->execute($inspector, $inspection, $this->payload());
        $this->assertSame(ApprovalStatus::Draft, $memo->approval_status);
        $this->assertNull($memo->document_number);
        $this->assertNull($memo->issued_at);
        $this->assertNull($memo->status);
        $this->assertSame(0, app(ApprovalService::class)->pendingCount($project, $head));

        $submission = $approvals->submit($inspector, $memo, 'Mohon ditinjau.');
        $this->assertSame(1, $submission->round);
        $this->assertSame(ApprovalDecision::Pending, $submission->status);
        $this->assertSame(1, $approvals->pendingCount($project, $head));
        $this->assertTrue(Gate::forUser($head)->allows('approve', $memo));
        $this->assertTrue($approvals->canApprove($head, $memo));

        $decision = $approvals->approve($head, $memo);
        $memo->refresh();

        $this->assertSame(ApprovalStatus::Approved, $memo->approval_status);
        $this->assertNotNull($memo->document_number);
        $this->assertNotNull($memo->issued_at);
        $this->assertSame(MemoStatus::Open, $memo->status);
        $this->assertSame(ApprovalDecision::Approved, $decision->status);
        $this->assertNotNull($decision->verification_token);
        $this->assertSame($head->name, $decision->approver_name);
        $this->assertSame(0, $approvals->pendingCount($project, $head));
        $this->assertDatabaseHas('document_sequences', [
            'project_id' => $project->id,
            'document_type' => 'memo',
            'last_number' => 1,
        ]);
    }

    public function test_pending_count_follows_decision_authorization(): void
    {
        $project = $this->project('APRWF10');
        $head = $this->member($project, 'NRHEAD10', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $inspector = $this->member($project, 'NRPINS10', ProjectRole::Inspector, 4);
        $approvals = app(ApprovalService::class);
        $memo = app(CreateMemoAction::class)->execute(
            $inspector,
            $this->inspection($project, $inspector, 'SIR/001/APRWF10/2026'),
            $this->payload(),
        );

        $approvals->submit($inspector, $memo);

        $this->assertSame(1, $approvals->pendingCount($project, $head));

        $memo->update(['created_by' => $head->id]);
        $memo->refresh();

        $this->assertFalse($approvals->canApprove($head, $memo));
        $this->assertSame(0, $approvals->pendingCount($project, $head));
    }

    public function test_rejected_memo_can_be_revised_and_resubmitted_in_next_round(): void
    {
        $project = $this->project('APRWF02');
        $head = $this->member($project, 'NRHEAD02', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $inspector = $this->member($project, 'NRPINS02', ProjectRole::Inspector, 4);
        $inspection = $this->inspection($project, $inspector, 'SIR/001/APRWF02/2026');
        $approvals = app(ApprovalService::class);

        $memo = app(CreateMemoAction::class)->execute($inspector, $inspection, $this->payload());
        $approvals->submit($inspector, $memo);
        $approvals->reject($head, $memo, 'Uraian belum lengkap.');

        $memo->refresh();
        $this->assertSame(ApprovalStatus::Rejected, $memo->approval_status);
        $this->assertNull($memo->document_number);
        $this->assertSame(1, $approvals->latestRound($memo));

        app(UpdateMemoAction::class)->execute($inspector, $memo, $this->payload(['body' => 'Uraian sudah diperbaiki.']));
        $secondSubmission = $approvals->submit($inspector, $memo);

        $this->assertSame(2, $secondSubmission->round);
        $this->assertSame(2, $approvals->latestRound($memo));
        $this->assertSame(2, $memo->approvals()->count());
        $this->assertDatabaseHas('approvals', [
            'approvable_id' => $memo->id,
            'round' => 1,
            'status' => ApprovalDecision::Rejected->value,
            'decision_note' => 'Uraian belum lengkap.',
        ]);

        $approvals->approve($head, $memo);
        $this->assertNotNull($memo->refresh()->document_number);

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('memos.show', $memo))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('memos/show')
                ->where('memo.approval_status', ApprovalStatus::Approved->value)
                ->where('approval.decision_note', null)
                ->where('approval.history.1.note', 'Uraian belum lengkap.'));
    }

    public function test_reject_without_note_is_rejected(): void
    {
        $project = $this->project('APRWF03');
        $head = $this->member($project, 'NRHEAD03', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $inspector = $this->member($project, 'NRPINS03', ProjectRole::Inspector, 4);
        $memo = app(CreateMemoAction::class)->execute(
            $inspector,
            $this->inspection($project, $inspector, 'SIR/001/APRWF03/2026'),
            $this->payload(),
        );
        app(ApprovalService::class)->submit($inspector, $memo);

        $this->assertValidationFails(
            fn () => app(ApprovalService::class)->reject($head, $memo, '  '),
            'Catatan penolakan wajib diisi.',
        );
    }

    public function test_creator_and_system_admin_cannot_approve_and_head_cannot_create_memo(): void
    {
        $project = $this->project('APRWF04');
        $head = $this->member($project, 'NRHEAD04', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $inspector = $this->member($project, 'NRPINS04', ProjectRole::Inspector, 4);
        $admin = User::factory()->create([
            'system_role' => SystemRole::Admin,
            'job_title_level' => JobTitleLevel::ProjectLead->value,
            'leadership_role' => LeadershipRole::ProjectHead,
        ]);
        $project->users()->attach($admin, ['role' => ProjectRole::ProjectHead->value]);
        $memo = app(CreateMemoAction::class)->execute(
            $inspector,
            $this->inspection($project, $inspector, 'SIR/001/APRWF04/2026'),
            $this->payload(),
        );
        app(ApprovalService::class)->submit($inspector, $memo);

        $this->assertFalse(Gate::forUser($head)->allows('create', Memo::class));
        $this->assertFalse(Gate::forUser($inspector)->allows('approve', $memo));
        $this->assertFalse(Gate::forUser($admin)->allows('approve', $memo));
        $this->assertFalse(app(ApprovalService::class)->canApprove($inspector, $memo));
        $this->assertFalse(app(ApprovalService::class)->canApprove($admin, $memo));
        $this->assertValidationFails(fn () => app(ApprovalService::class)->approve($inspector, $memo));
    }

    public function test_level_four_or_level_three_without_leadership_role_cannot_approve(): void
    {
        $project = $this->project('APRWF05');
        $inspector = $this->member($project, 'NRPINS05', ProjectRole::Inspector, 4);
        $levelFour = $this->member($project, 'NRHEAD05', ProjectRole::ProjectHead, 4, LeadershipRole::ProjectHead);
        $noLeadership = $this->member($project, 'NRHEAD06', ProjectRole::ProjectHead, 3, null);
        $memo = app(CreateMemoAction::class)->execute(
            $inspector,
            $this->inspection($project, $inspector, 'SIR/001/APRWF05/2026'),
            $this->payload(),
        );
        app(ApprovalService::class)->submit($inspector, $memo);

        $this->assertFalse($levelFour->canBeProjectHead());
        $this->assertFalse($noLeadership->canBeProjectHead());
        $this->assertFalse(Gate::forUser($levelFour)->allows('approve', $memo));
        $this->assertFalse(Gate::forUser($noLeadership)->allows('approve', $memo));
        $this->assertFalse(app(ApprovalService::class)->canApprove($levelFour, $memo));
        $this->assertFalse(app(ApprovalService::class)->canApprove($noLeadership, $memo));
    }

    public function test_pending_memo_cannot_be_resubmitted_or_edited_but_submitter_can_cancel(): void
    {
        $project = $this->project('APRWF06');
        $head = $this->member($project, 'NRHEAD07', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $inspector = $this->member($project, 'NRPINS07', ProjectRole::Inspector, 4);
        $memo = app(CreateMemoAction::class)->execute(
            $inspector,
            $this->inspection($project, $inspector, 'SIR/001/APRWF06/2026'),
            $this->payload(),
        );
        app(ApprovalService::class)->submit($inspector, $memo);

        $this->assertValidationFails(fn () => app(ApprovalService::class)->submit($inspector, $memo));
        $this->assertValidationFails(
            fn () => app(UpdateMemoAction::class)->execute($inspector, $memo, $this->payload()),
        );
        $this->assertValidationFails(fn () => app(ApprovalService::class)->cancel($head, $memo));

        $cancelled = app(ApprovalService::class)->cancel($inspector, $memo);
        $this->assertSame(ApprovalDecision::Cancelled, $cancelled->status);
        $this->assertSame(ApprovalStatus::Draft, $memo->refresh()->approval_status);
        $this->assertSame(2, app(ApprovalService::class)->submit($inspector, $memo)->round);
    }

    public function test_approved_memo_is_locked(): void
    {
        $project = $this->project('APRWF07');
        $head = $this->member($project, 'NRHEAD08', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $inspector = $this->member($project, 'NRPINS08', ProjectRole::Inspector, 4);
        $memo = app(CreateMemoAction::class)->execute(
            $inspector,
            $this->inspection($project, $inspector, 'SIR/001/APRWF07/2026'),
            $this->payload(),
        );
        app(ApprovalService::class)->submit($inspector, $memo);
        app(ApprovalService::class)->approve($head, $memo);

        $this->assertFalse(Gate::forUser($inspector)->allows('update', $memo));
        $this->assertValidationFails(
            fn () => app(UpdateMemoAction::class)->execute($inspector, $memo, $this->payload()),
        );
    }

    public function test_draft_and_rejected_do_not_consume_memo_number(): void
    {
        $project = $this->project('APRWF08');
        $head = $this->member($project, 'NRHEAD09', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $inspector = $this->member($project, 'NRPINS09', ProjectRole::Inspector, 4);
        $firstInspection = $this->inspection($project, $inspector, 'SIR/001/APRWF08/2026');
        $approvals = app(ApprovalService::class);

        $rejected = app(CreateMemoAction::class)->execute($inspector, $firstInspection, $this->payload());
        $approvals->submit($inspector, $rejected);
        $approvals->reject($head, $rejected, 'Perbaiki.');

        $this->assertNull($rejected->fresh()->document_number);
        $this->assertDatabaseMissing('document_sequences', [
            'project_id' => $project->id,
            'document_type' => 'memo',
        ]);

        $secondInspection = $this->inspection($project, $inspector, 'SIR/002/APRWF08/2026');
        $published = app(CreateMemoAction::class)->execute($inspector, $secondInspection, $this->payload());
        $approvals->submit($inspector, $published);
        $approvals->approve($head, $published);

        $this->assertSame('MEMO/001/APRWF08/2026', $published->fresh()->document_number);
    }

    public function test_unpublished_memo_does_not_block_sir_closing(): void
    {
        $project = $this->project('APRWF09');
        $head = $this->member($project, 'NRHEAD10', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $inspector = $this->member($project, 'NRPINS10', ProjectRole::Inspector, 4);
        $inspection = $this->inspection($project, $inspector, 'SIR/001/APRWF09/2026');
        $approvals = app(ApprovalService::class);
        $memos = app(MemoService::class);

        $draft = app(CreateMemoAction::class)->execute($inspector, $inspection, $this->payload());
        $pending = app(CreateMemoAction::class)->execute($inspector, $inspection, $this->payload());
        $approvals->submit($inspector, $pending);

        $this->assertTrue($memos->allMemosClosed($inspection));

        $published = app(CreateMemoAction::class)->execute($inspector, $inspection, $this->payload());
        $approvals->submit($inspector, $published);
        $approvals->approve($head, $published);

        $this->assertFalse($memos->allMemosClosed($inspection));
        $this->assertTrue($memos->allOtherMemosClosed($published));
        $this->assertFalse($memos->allOtherMemosClosed($draft));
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

    /** @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'aspect_id' => MemoAspect::query()->firstOrFail()->id,
            'addressee' => 'PT Kontraktor',
            'work_area' => 'Area A',
            'body' => 'Isi memo',
            'instruction' => 'Instruksi',
            'cc' => [],
            'deadline_days' => 3,
            'issued_at' => now()->toDateString(),
        ], $overrides);
    }

    /** @param callable(): mixed $callback */
    private function assertValidationFails(callable $callback, ?string $message = null): void
    {
        try {
            $callback();
            $this->fail('ValidationExceptionExpected');
        } catch (ValidationException $exception) {
            if ($message !== null) {
                $this->assertStringContainsString($message, json_encode($exception->errors(), JSON_UNESCAPED_UNICODE));
            }
        }
    }
}
