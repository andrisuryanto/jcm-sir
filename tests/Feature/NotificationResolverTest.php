<?php

namespace Tests\Feature;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStatus;
use App\Enums\InspectionStatus;
use App\Enums\LeadershipRole;
use App\Enums\MemoStatus;
use App\Enums\NotificationEvent;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Models\Approval;
use App\Models\Inspection;
use App\Models\InspectionCategory;
use App\Models\InspectionGroup;
use App\Models\Memo;
use App\Models\MemoAspect;
use App\Models\Project;
use App\Models\User;
use App\Notifications\DocumentClosedNotification;
use App\Notifications\InspectionGroupMovedNotification;
use App\Notifications\InspectionReopenedNotification;
use App\Notifications\MemoApprovedNotification;
use App\Notifications\MemoCreatedNotification;
use App\Notifications\MemoRejectedNotification;
use App\Notifications\MemoSubmittedNotification;
use App\Notifications\MemoUpdatedNotification;
use App\Services\NotificationRecipientResolver;
use App\Services\NotificationResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Tests\TestCase;

class NotificationResolverTest extends TestCase
{
    use RefreshDatabase;

    public function test_memo_submission_recipients_follow_can_decide_exactly(): void
    {
        $project = $this->project('NTFY01');
        $creator = $this->member($project, 'NRCREATE1', ProjectRole::Inspector, 4);
        $submitter = $this->member($project, 'NRSUBMIT1', ProjectRole::Inspector, 4);
        $head = $this->member($project, 'NRHEAD001', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $lastUpdater = $this->member($project, 'NRUPDAT01', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $inactiveHead = $this->member($project, 'NRINACT01', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead, false);
        $levelFourHead = $this->member($project, 'NRLVL401', ProjectRole::ProjectHead, 4, LeadershipRole::ProjectHead);
        $noLeadershipHead = $this->member($project, 'NRNOLEAD1', ProjectRole::ProjectHead, 3, null);
        $nonMemberHead = $this->member($this->project('NTFY01X'), 'NRNONMEM1', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);

        $memo = $this->memo($project, $creator, $this->inspection($project, $creator, 'SIR/001/NTFY01/2026'));
        $memo->update([
            'approval_status' => ApprovalStatus::Pending,
            'updated_by' => $lastUpdater->id,
            'extra_data' => ['last_updated_by' => $lastUpdater->id],
        ]);
        $approval = $this->approval($memo, $submitter);

        $recipients = app(NotificationRecipientResolver::class)
            ->resolve(NotificationEvent::MemoSubmitted, $approval, $submitter);

        $this->assertSame([$head->id], $recipients->pluck('id')->all());
    }

    public function test_decision_recipients_include_creator_submitter_and_last_updater_once(): void
    {
        $project = $this->project('NTFY02');
        $creator = $this->member($project, 'NRCREATE2', ProjectRole::Inspector, 4);
        $submitter = $this->member($project, 'NRSUBMIT2', ProjectRole::Inspector, 4);
        $head = $this->member($project, 'NRHEAD002', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $lastUpdater = $this->member($project, 'NRUPDAT02', ProjectRole::Inspector, 4);

        $memo = $this->memo($project, $creator, $this->inspection($project, $creator, 'SIR/001/NTFY02/2026'));
        $memo->update([
            'approval_status' => ApprovalStatus::Pending,
            'updated_by' => $lastUpdater->id,
        ]);
        $approval = $this->approval($memo, $submitter);

        $recipients = app(NotificationRecipientResolver::class)
            ->resolve(NotificationEvent::MemoApproved, $approval, $head);

        $this->assertEqualsCanonicalizing(
            [$creator->id, $submitter->id, $lastUpdater->id],
            $recipients->pluck('id')->all(),
        );
    }

    public function test_group_recipients_use_current_or_new_group_membership_and_exclude_actor(): void
    {
        $project = $this->project('NTFY03');
        $creator = $this->member($project, 'NRCREATE3', ProjectRole::Inspector, 4);
        $coordinator = $this->member($project, 'NRCOORD03', ProjectRole::Coordinator, 3);
        $member = $this->member($project, 'NRGROUP03', ProjectRole::Inspector, 4);
        $newMember = $this->member($project, 'NRNEWGR03', ProjectRole::Inspector, 4);

        $oldGroup = $this->group($project, 'Lama');
        $oldGroup->users()->attach([$creator->id, $coordinator->id, $member->id]);
        $newGroup = $this->group($project, 'Baru');
        $newGroup->users()->attach([$creator->id, $newMember->id]);

        $inspection = $this->inspection($project, $creator, 'SIR/001/NTFY03/2026', $oldGroup);
        $resolver = app(NotificationRecipientResolver::class);

        $this->assertEqualsCanonicalizing(
            [$creator->id, $member->id],
            $resolver->resolve(NotificationEvent::InspectionReopened, $inspection, $coordinator)
                ->pluck('id')->all(),
        );

        $this->assertEqualsCanonicalizing(
            [$creator->id, $newMember->id],
            $resolver->resolve(NotificationEvent::InspectionGroupMoved, $inspection, $coordinator, $newGroup)
                ->pluck('id')->all(),
        );
    }

    public function test_creator_based_events_notify_creator_except_actor(): void
    {
        $project = $this->project('NTFY04');
        $creator = $this->member($project, 'NRCREATE4', ProjectRole::Inspector, 4);
        $other = $this->member($project, 'NROTHER4', ProjectRole::Inspector, 4);
        $inspection = $this->inspection($project, $creator, 'SIR/001/NTFY04/2026');
        $memo = $this->memo($project, $creator, $inspection);
        $resolver = app(NotificationRecipientResolver::class);

        $this->assertSame(
            [$creator->id],
            $resolver->resolve(NotificationEvent::MemoUpdated, $memo, $other)->pluck('id')->all(),
        );
        $this->assertSame(
            [$creator->id],
            $resolver->resolve(NotificationEvent::MemoCreated, $memo, $other)->pluck('id')->all(),
        );
        $this->assertSame(
            [$creator->id],
            $resolver->resolve(NotificationEvent::DocumentClosed, $memo, $other)->pluck('id')->all(),
        );
        $this->assertSame(
            [$creator->id],
            $resolver->resolve(NotificationEvent::DocumentClosed, $inspection, $other)->pluck('id')->all(),
        );
        $this->assertCount(
            0,
            $resolver->resolve(NotificationEvent::MemoUpdated, $memo, $creator),
        );
    }

    public function test_store_merges_within_ten_minutes_and_completion_marks_submission_read_for_all(): void
    {
        $project = $this->project('NTFY05');
        $creator = $this->member($project, 'NRCREATE5', ProjectRole::Inspector, 4);
        $submitter = $this->member($project, 'NRSUBMIT5', ProjectRole::Inspector, 4);
        $head = $this->member($project, 'NRHEAD005', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $memo = $this->memo($project, $creator, $this->inspection($project, $creator, 'SIR/001/NTFY05/2026'));
        $memo->update(['approval_status' => ApprovalStatus::Pending]);
        $approval = $this->approval($memo, $submitter);
        $resolver = app(NotificationResolver::class);

        $this->assertSame(1, $resolver->store(
            NotificationEvent::MemoSubmitted,
            $approval,
            $submitter,
            $this->data('Ringkasan awal'),
            'test.notification',
        ));
        $this->assertDatabaseCount('notifications', 1);

        $this->assertSame(0, $resolver->store(
            NotificationEvent::MemoSubmitted,
            $approval,
            $submitter,
            $this->data('Ringkasan diperbarui'),
            'test.notification',
        ));
        $this->assertDatabaseCount('notifications', 1);
        $this->assertSame(
            'Ringkasan diperbarui',
            DatabaseNotification::query()->firstOrFail()->data['body'],
        );

        DatabaseNotification::query()->update(['created_at' => now()->subMinutes(11)]);

        $this->assertSame(1, $resolver->store(
            NotificationEvent::MemoSubmitted,
            $approval,
            $submitter,
            $this->data('Peristiwa baru'),
            'test.notification',
        ));
        $this->assertDatabaseCount('notifications', 2);

        $this->assertSame(2, $resolver->complete(NotificationEvent::MemoSubmitted, $approval));
        $this->assertSame(0, DatabaseNotification::query()->whereNull('read_at')->count());
    }

    public function test_notification_classes_build_database_payload_for_each_event(): void
    {
        $project = $this->project('NTFY06');
        $creator = $this->member($project, 'NRCREATE6', ProjectRole::Inspector, 4);
        $actor = $this->member($project, 'NRACTOR06', ProjectRole::Coordinator, 3);
        $group = $this->group($project, 'Kelompok Baru');
        $inspection = $this->inspection($project, $creator, 'SIR/001/NTFY06/2026', $group);
        $memo = $this->memo($project, $creator, $inspection);
        $approval = $this->approval($memo, $creator);
        $approval->update([
            'status' => ApprovalDecision::Rejected,
            'decision_note' => 'Uraian belum lengkap.',
            'decided_by' => $actor->id,
        ]);
        $memo->update(['approval_status' => ApprovalStatus::Rejected]);

        $submitted = MemoSubmittedNotification::make($approval, $actor)->toDatabase($actor);
        $approved = MemoApprovedNotification::make($approval, $actor)->toDatabase($actor);
        $rejected = MemoRejectedNotification::make($approval, $actor)->toDatabase($actor);
        $reopened = InspectionReopenedNotification::make($inspection, $actor, 'Perlu ditindaklanjuti.')->toDatabase($actor);
        $closed = DocumentClosedNotification::make($memo, $actor, 'Selesai.')->toDatabase($actor);
        $updated = MemoUpdatedNotification::make($memo, $actor)->toDatabase($actor);
        $created = MemoCreatedNotification::make($memo, $actor)->toDatabase($actor);
        $moved = InspectionGroupMovedNotification::make($inspection, $group, $actor)->toDatabase($actor);

        $this->assertSame('memo.submitted', $submitted['event']);
        $this->assertSame('approvals.show', $submitted['route_name']);
        $this->assertSame(['approval' => $approval->id], $submitted['route_parameters']);
        $this->assertSame('memo.approved', $approved['event']);
        $this->assertSame('memos.show', $approved['route_name']);
        $this->assertSame('memo.rejected', $rejected['event']);
        $this->assertSame('Uraian belum lengkap.', $rejected['decision_note']);
        $this->assertSame('inspection.reopened', $reopened['event']);
        $this->assertSame('Perlu ditindaklanjuti.', $reopened['reason']);
        $this->assertSame('findings.show', $reopened['route_name']);
        $this->assertSame('document.closed', $closed['event']);
        $this->assertSame('memos.show', $closed['route_name']);
        $this->assertSame('Selesai.', $closed['closing_note']);
        $this->assertSame('memo.updated', $updated['event']);
        $this->assertSame('memo.created', $created['event']);
        $this->assertSame('inspection.group_moved', $moved['event']);
        $this->assertSame('Kelompok Baru', $moved['group_name']);
        $this->assertSame($actor->id, $moved['actor_id']);
    }

    public function test_send_persists_notification_class_and_route_payload(): void
    {
        $project = $this->project('NTFY07');
        $creator = $this->member($project, 'NRCREATE7', ProjectRole::Inspector, 4);
        $submitter = $this->member($project, 'NRSUBMIT7', ProjectRole::Inspector, 4);
        $head = $this->member($project, 'NRHEAD007', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $memo = $this->memo($project, $creator, $this->inspection($project, $creator, 'SIR/001/NTFY07/2026'));
        $memo->update(['approval_status' => ApprovalStatus::Pending]);
        $approval = $this->approval($memo, $submitter);

        $this->assertSame(1, app(NotificationResolver::class)->send(
            NotificationEvent::MemoSubmitted,
            $approval,
            $submitter,
        ));

        $notification = DatabaseNotification::query()->firstOrFail();

        $this->assertSame(MemoSubmittedNotification::class, $notification->type);
        $this->assertSame($head->id, $notification->notifiable_id);
        $this->assertSame('approvals.show', $notification->data['route_name']);
        $this->assertSame($submitter->id, $notification->data['actor_id']);
        $this->assertSame($memo->getMorphClass(), $notification->subject_type);
        $this->assertSame($memo->id, $notification->subject_id);
    }

    /** @return array<string, mixed> */
    private function data(string $body): array
    {
        return [
            'title' => 'Memo diajukan',
            'body' => $body,
            'url' => '/approvals/1',
        ];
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

    private function member(
        Project $project,
        string $nrp,
        ProjectRole $role,
        int $level,
        ?LeadershipRole $leadershipRole = null,
        bool $active = true,
    ): User {
        $user = User::factory()->create([
            'nrp' => $nrp,
            'job_title_level' => $level,
            'leadership_role' => $leadershipRole,
            'is_active' => $active,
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

    private function memo(Project $project, User $creator, Inspection $inspection): Memo
    {
        $aspect = MemoAspect::create(['project_id' => $project->id, 'name' => 'Mutu']);

        return Memo::create([
            'project_id' => $project->id,
            'inspection_id' => $inspection->id,
            'aspect_id' => $aspect->id,
            'created_by' => $creator->id,
            'issuer_name' => $creator->name,
            'addressee' => 'PT Kontraktor',
            'work_area' => 'Area A',
            'body' => 'Isi memo',
            'instruction' => 'Instruksi',
            'cc' => [],
            'deadline_days' => 3,
            'issued_at' => now()->toDateString(),
            'status' => MemoStatus::Open->value,
        ]);
    }

    private function approval(Memo $memo, User $submitter): Approval
    {
        return Approval::create([
            'project_id' => $memo->project_id,
            'approvable_type' => $memo->getMorphClass(),
            'approvable_id' => $memo->id,
            'round' => 1,
            'status' => ApprovalDecision::Pending,
            'submitted_by' => $submitter->id,
            'submitted_at' => now(),
        ]);
    }
}
