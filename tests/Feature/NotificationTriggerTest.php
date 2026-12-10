<?php

namespace Tests\Feature;

use App\Actions\CloseInspectionAction;
use App\Actions\CloseMemoAction;
use App\Actions\CreateMemoAction;
use App\Actions\ReopenInspectionAction;
use App\Actions\UpdateMemoAction;
use App\Enums\ApprovalStatus;
use App\Enums\InspectionStatus;
use App\Enums\LeadershipRole;
use App\Enums\MemoStatus;
use App\Enums\NotificationEvent;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Models\Inspection;
use App\Models\InspectionCategory;
use App\Models\InspectionGroup;
use App\Models\Memo;
use App\Models\MemoAspect;
use App\Models\Project;
use App\Models\User;
use App\Notifications\MemoRejectedNotification;
use App\Services\ApprovalService;
use App\Services\InspectionGroupService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class NotificationTriggerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_submission_notifies_only_eligible_approver(): void
    {
        $project = $this->project('NTRIG01');
        $creator = $this->member($project, 'NTRCREA01', ProjectRole::Inspector, 4);
        $submitter = $this->member($project, 'NTRSUBM01', ProjectRole::Inspector, 4);
        $head = $this->member($project, 'NTRHEAD01', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $ineligibleHead = $this->member($project, 'NTRHEAD02', ProjectRole::ProjectHead, 4, LeadershipRole::ProjectHead);

        $memo = app(CreateMemoAction::class)->execute(
            $creator,
            $this->inspection($project, $creator, 'SIR/001/NTRIG01/2026'),
            $this->payload(),
        );
        app(ApprovalService::class)->submit($submitter, $memo);

        $this->assertCount(1, $this->notifications($head, NotificationEvent::MemoSubmitted));
        $this->assertCount(0, $this->notifications($creator, NotificationEvent::MemoSubmitted));
        $this->assertCount(0, $this->notifications($submitter, NotificationEvent::MemoSubmitted));
        $this->assertCount(0, $this->notifications($ineligibleHead, NotificationEvent::MemoSubmitted));
    }

    public function test_approval_completes_submission_for_all_approvers_and_notifies_originators(): void
    {
        $project = $this->project('NTRIG02');
        $creator = $this->member($project, 'NTRCREA02', ProjectRole::Inspector, 4);
        $submitter = $this->member($project, 'NTRSUBM02', ProjectRole::Inspector, 4);
        $firstHead = $this->member($project, 'NTRHEAD03', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $secondHead = $this->member($project, 'NTRHEAD04', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);

        $memo = app(CreateMemoAction::class)->execute(
            $creator,
            $this->inspection($project, $creator, 'SIR/001/NTRIG02/2026'),
            $this->payload(),
        );
        app(ApprovalService::class)->submit($submitter, $memo);
        app(ApprovalService::class)->approve($firstHead, $memo);

        $this->assertSame(0, $this->notifications($firstHead, NotificationEvent::MemoSubmitted)->whereNull('read_at')->count());
        $this->assertSame(0, $this->notifications($secondHead, NotificationEvent::MemoSubmitted)->whereNull('read_at')->count());
        $this->assertCount(1, $this->notifications($creator, NotificationEvent::MemoApproved));
        $this->assertCount(1, $this->notifications($submitter, NotificationEvent::MemoApproved));
        $this->assertCount(0, $this->notifications($firstHead, NotificationEvent::MemoApproved));
    }

    public function test_rejection_and_cancellation_settle_submission_notification(): void
    {
        $project = $this->project('NTRIG03');
        $creator = $this->member($project, 'NTRCREA03', ProjectRole::Inspector, 4);
        $submitter = $this->member($project, 'NTRSUBM03', ProjectRole::Inspector, 4);
        $head = $this->member($project, 'NTRHEAD05', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $inspection = $this->inspection($project, $creator, 'SIR/001/NTRIG03/2026');
        $approvals = app(ApprovalService::class);

        $rejected = app(CreateMemoAction::class)->execute($creator, $inspection, $this->payload());
        $approvals->submit($submitter, $rejected);
        $approvals->reject($head, $rejected, 'Uraian belum lengkap.');

        $this->assertSame(0, $this->notifications($head, NotificationEvent::MemoSubmitted)->whereNull('read_at')->count());
        $rejection = $this->notifications($creator, NotificationEvent::MemoRejected)->firstOrFail();
        $this->assertSame(MemoRejectedNotification::class, $rejection->type);
        $this->assertSame('Uraian belum lengkap.', $rejection->data['decision_note']);

        $cancelled = app(CreateMemoAction::class)->execute($creator, $inspection, $this->payload());
        $approvals->submit($submitter, $cancelled);
        $beforeCancel = DatabaseNotification::query()->count();
        $approvals->cancel($submitter, $cancelled);

        $this->assertSame(0, $this->notifications($head, NotificationEvent::MemoSubmitted)->whereNull('read_at')->count());
        $this->assertSame($beforeCancel, DatabaseNotification::query()->count());
    }

    public function test_memo_creation_and_update_notify_other_users(): void
    {
        $project = $this->project('NTRIG04');
        $sirCreator = $this->member($project, 'NTRCREA04', ProjectRole::Inspector, 4);
        $memoCreator = $this->member($project, 'NTRMEMO04', ProjectRole::Inspector, 4);
        $editor = $this->member($project, 'NTRUPDA04', ProjectRole::Inspector, 4);
        $inspection = $this->inspection($project, $sirCreator, 'SIR/001/NTRIG04/2026');

        $memo = app(CreateMemoAction::class)->execute(
            $memoCreator,
            $inspection,
            $this->payload(),
        );
        app(UpdateMemoAction::class)->execute(
            $editor,
            $memo,
            $this->payload(['body' => 'Uraian sudah diperbaiki.']),
        );

        $this->assertCount(1, $this->notifications($sirCreator, NotificationEvent::MemoCreated));
        $this->assertCount(0, $this->notifications($memoCreator, NotificationEvent::MemoCreated));
        $this->assertCount(1, $this->notifications($memoCreator, NotificationEvent::MemoUpdated));
        $this->assertCount(0, $this->notifications($editor, NotificationEvent::MemoUpdated));
    }

    public function test_group_and_closure_events_notify_correct_users(): void
    {
        $project = $this->project('NTRIG05');
        $creator = $this->member($project, 'NTRCREA05', ProjectRole::Inspector, 4);
        $coordinator = $this->member($project, 'NTRCOOR05', ProjectRole::Coordinator, 3);
        $member = $this->member($project, 'NTRMEMB05', ProjectRole::Inspector, 4);
        $newMember = $this->member($project, 'NTRNEWMB05', ProjectRole::Inspector, 4);

        $oldGroup = $this->group($project, 'Lama');
        $oldGroup->users()->attach([$creator->id, $coordinator->id, $member->id]);
        $newGroup = $this->group($project, 'Baru');
        $newGroup->users()->attach([$creator->id, $newMember->id]);

        $inspection = $this->inspection($project, $creator, 'SIR/001/NTRIG05/2026', $oldGroup);
        $inspection->update(['status' => InspectionStatus::Closed->value]);

        app(ReopenInspectionAction::class)->execute($coordinator, $inspection, 'Perlu ditindaklanjuti.');
        $this->assertCount(1, $this->notifications($creator, NotificationEvent::InspectionReopened));
        $this->assertCount(1, $this->notifications($member, NotificationEvent::InspectionReopened));
        $this->assertCount(0, $this->notifications($coordinator, NotificationEvent::InspectionReopened));
        $this->assertSame(
            'Perlu ditindaklanjuti.',
            $this->notifications($creator, NotificationEvent::InspectionReopened)->firstOrFail()->data['reason'],
        );

        app(InspectionGroupService::class)->moveInspection($inspection, $newGroup, $coordinator);
        $this->assertCount(1, $this->notifications($creator, NotificationEvent::InspectionGroupMoved));
        $this->assertCount(1, $this->notifications($newMember, NotificationEvent::InspectionGroupMoved));
        $this->assertCount(0, $this->notifications($member, NotificationEvent::InspectionGroupMoved));

        $memo = $this->closedMemo($project, $inspection, $creator);
        app(CloseMemoAction::class)->execute($coordinator, $memo, [
            'evidence' => [UploadedFile::fake()->image('bukti.jpg')],
            'captions' => ['Bukti'],
            'closing_note' => 'Selesai.',
            'close_inspection' => false,
        ]);
        $this->assertCount(1, $this->notifications($creator, NotificationEvent::DocumentClosed));
        $this->assertCount(0, $this->notifications($coordinator, NotificationEvent::DocumentClosed));

        $otherInspection = $this->inspection($project, $creator, 'SIR/002/NTRIG05/2026', $newGroup);
        $this->closedMemo($project, $otherInspection, $creator, MemoStatus::Closed);
        app(CloseInspectionAction::class)->execute($coordinator, $otherInspection, 'SIR selesai.');
        $this->assertCount(2, $this->notifications($creator, NotificationEvent::DocumentClosed));
    }

    public function test_notifications_are_not_created_when_transaction_rolls_back(): void
    {
        $project = $this->project('NTRIG06');
        $creator = $this->member($project, 'NTRCREA06', ProjectRole::Inspector, 4);
        $submitter = $this->member($project, 'NTRSUBM06', ProjectRole::Inspector, 4);
        $head = $this->member($project, 'NTRHEAD06', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $memo = app(CreateMemoAction::class)->execute(
            $creator,
            $this->inspection($project, $creator, 'SIR/001/NTRIG06/2026'),
            $this->payload(),
        );

        try {
            DB::transaction(function () use ($submitter, $memo): void {
                app(ApprovalService::class)->submit($submitter, $memo);

                throw new RuntimeException('rollback');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('rollback', $exception->getMessage());
        }

        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('approvals', 0);
        $this->assertCount(0, $this->notifications($head, NotificationEvent::MemoSubmitted));
    }

    /** @return EloquentCollection<int, DatabaseNotification> */
    private function notifications(User $user, NotificationEvent $event): EloquentCollection
    {
        return DatabaseNotification::query()
            ->where('notifiable_type', $user->getMorphClass())
            ->where('notifiable_id', $user->getKey())
            ->where('event', $event->value)
            ->get();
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

    private function group(Project $project, string $name): InspectionGroup
    {
        return InspectionGroup::create([
            'project_id' => $project->id,
            'name' => $name,
            'is_active' => true,
        ]);
    }

    private function inspection(
        Project $project,
        User $creator,
        string $number,
        ?InspectionGroup $group = null,
    ): Inspection {
        $category = InspectionCategory::firstOrCreate([
            'project_id' => $project->id,
            'name' => 'Struktur',
        ]);

        return Inspection::create([
            'project_id' => $project->id,
            'document_number' => $number,
            'category_id' => $category->id,
            'group_id' => $group?->id ?? $project->inspectionGroups()->where('name', 'Umum')->firstOrFail()->id,
            'created_by' => $creator->id,
            'inspector_name' => $creator->name,
            'inspected_at' => now(),
            'work_area' => 'Area A',
            'description' => 'Temuan',
            'follow_up' => 'Perbaiki',
            'status' => InspectionStatus::Open->value,
        ]);
    }

    private function closedMemo(
        Project $project,
        Inspection $inspection,
        User $creator,
        MemoStatus $status = MemoStatus::Open,
    ): Memo {
        return Memo::create([
            'project_id' => $project->id,
            'inspection_id' => $inspection->id,
            'document_number' => 'MEMO/'.$inspection->id.'/'.$project->code,
            'approval_status' => ApprovalStatus::Approved,
            'aspect_id' => MemoAspect::query()->where('project_id', $project->id)->firstOrFail()->id,
            'created_by' => $creator->id,
            'issuer_name' => $creator->name,
            'addressee' => 'PT Kontraktor',
            'work_area' => 'Area A',
            'body' => 'Isi memo',
            'instruction' => 'Instruksi',
            'cc' => [],
            'deadline_days' => 3,
            'issued_at' => now()->toDateString(),
            'received_at' => now()->toDateString(),
            'status' => $status->value,
            'closed_at' => $status === MemoStatus::Closed ? now() : null,
            'closed_by' => $status === MemoStatus::Closed ? $creator->id : null,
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
}
