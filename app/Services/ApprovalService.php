<?php

namespace App\Services;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStatus;
use App\Enums\InspectionStatus;
use App\Enums\MemoStatus;
use App\Enums\NotificationEvent;
use App\Enums\ProjectRole;
use App\Models\Approval;
use App\Models\ApprovalSetting;
use App\Models\Memo;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ApprovalService
{
    public function __construct(
        private readonly MemoService $memos,
        private readonly NotificationResolver $notifications,
    ) {}

    /** @param array<string, mixed> $extra */
    public function submit(User $actor, Memo $memo, ?string $note = null): Approval
    {
        return DB::transaction(function () use ($actor, $memo, $note): Approval {
            $locked = $this->lockMemo($memo);

            if (! $this->canSubmit($actor, $locked)) {
                throw ValidationException::withMessages([
                    'approval' => 'Memo ini tidak dapat diajukan oleh pengguna ini.',
                ]);
            }

            if ($this->pendingApproval($locked) !== null) {
                throw ValidationException::withMessages([
                    'approval' => 'Masih ada pengajuan yang menunggu keputusan.',
                ]);
            }

            $approval = Approval::create([
                'project_id' => $locked->project_id,
                'approvable_type' => $locked->getMorphClass(),
                'approvable_id' => $locked->getKey(),
                'round' => $this->latestRound($locked) + 1,
                'status' => ApprovalDecision::Pending,
                'submitted_by' => $actor->id,
                'submitted_at' => now(),
            ]);

            $locked->approval_status = ApprovalStatus::Pending;
            $this->touchMemo($locked, $actor, ['submission_note' => $note]);
            $memo->refresh();

            DB::afterCommit(fn () => $this->notifications->send(
                NotificationEvent::MemoSubmitted,
                $approval,
                $actor,
            ));

            return $approval;
        });
    }

    public function cancel(User $actor, Memo $memo): Approval
    {
        return DB::transaction(function () use ($actor, $memo): Approval {
            $locked = $this->lockMemo($memo);
            $pending = $this->pendingApproval($locked);

            if ($locked->approval_status !== ApprovalStatus::Pending
                || $pending === null
                || $pending->submitted_by !== $actor->id) {
                throw ValidationException::withMessages([
                    'approval' => 'Hanya pengaju yang dapat membatalkan pengajuan ini.',
                ]);
            }

            $pending->update([
                'status' => ApprovalDecision::Cancelled,
                'decided_by' => $actor->id,
                'decided_at' => now(),
            ]);

            $locked->approval_status = ApprovalStatus::Draft;
            $this->touchMemo($locked, $actor, ['submission_note' => null]);
            $memo->refresh();

            DB::afterCommit(fn () => $this->notifications->complete(
                NotificationEvent::MemoSubmitted,
                $pending,
            ));

            return $pending;
        });
    }

    public function approve(User $actor, Memo $memo, ?string $note = null): Approval
    {
        return DB::transaction(function () use ($actor, $memo, $note): Approval {
            $locked = $this->lockMemo($memo);
            $this->assertCanDecide($actor, $locked);

            $approval = $this->pendingApproval($locked);

            if ($approval === null) {
                throw ValidationException::withMessages([
                    'approval' => 'Pengajuan tidak ditemukan.',
                ]);
            }

            $decidedAt = now();

            $approval->update(array_merge([
                'status' => ApprovalDecision::Approved,
                'decided_by' => $actor->id,
                'decided_at' => $decidedAt,
                'decision_note' => blank($note) ? null : $note,
                'verification_token' => Str::random(64),
            ], $this->approverSnapshot($actor, $locked)));

            $locked->approval_status = ApprovalStatus::Approved;
            $this->touchMemo($locked, $actor, [
                'approved_by' => $actor->id,
                'submission_note' => null,
            ]);

            $this->memos->issue($locked, $decidedAt);
            $this->memos->recordStatus($locked, null, MemoStatus::Open, $actor, 'Memo disetujui.');
            $memo->refresh();

            DB::afterCommit(function () use ($approval, $actor): void {
                $this->notifications->complete(NotificationEvent::MemoSubmitted, $approval);
                $this->notifications->send(NotificationEvent::MemoApproved, $approval, $actor);
            });

            return $approval;
        });
    }

    public function reject(User $actor, Memo $memo, string $note): Approval
    {
        if (trim($note) === '') {
            throw ValidationException::withMessages([
                'decision_note' => 'Catatan penolakan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($actor, $memo, $note): Approval {
            $locked = $this->lockMemo($memo);
            $this->assertCanDecide($actor, $locked);

            $approval = $this->pendingApproval($locked);

            if ($approval === null) {
                throw ValidationException::withMessages([
                    'approval' => 'Pengajuan tidak ditemukan.',
                ]);
            }

            $approval->update(array_merge([
                'status' => ApprovalDecision::Rejected,
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'decision_note' => $note,
            ], $this->approverSnapshot($actor, $locked)));

            $locked->approval_status = ApprovalStatus::Rejected;
            $this->touchMemo($locked, $actor, ['submission_note' => null]);
            $memo->refresh();

            DB::afterCommit(function () use ($approval, $actor): void {
                $this->notifications->complete(NotificationEvent::MemoSubmitted, $approval);
                $this->notifications->send(NotificationEvent::MemoRejected, $approval, $actor);
            });

            return $approval;
        });
    }

    public function canApprove(User $actor, Memo $memo): bool
    {
        return $this->canDecide($actor, $memo);
    }

    public function pendingCount(Project $project, ?User $user = null): int
    {
        if ($user !== null && ! $user->isEligibleMemoApprover($project)) {
            return 0;
        }

        $approvals = Approval::query()
            ->with('approvable')
            ->where('project_id', $project->getKey())
            ->where('status', ApprovalDecision::Pending->value)
            ->get();

        if ($user === null) {
            return $approvals->count();
        }

        return $approvals
            ->filter(fn (Approval $approval): bool => $approval->approvable instanceof Memo
                && $this->canDecide($user, $approval->approvable))
            ->count();
    }

    public function latestRound(Memo $memo): int
    {
        return (int) Approval::query()
            ->where('approvable_type', $memo->getMorphClass())
            ->where('approvable_id', $memo->getKey())
            ->max('round');
    }

    private function canSubmit(User $actor, Memo $memo): bool
    {
        $project = $memo->project;

        return ! $actor->isSystemAdmin()
            && $project->status->canCreateDocuments()
            && ApprovalSetting::isMemoRequired($project)
            && in_array($memo->approval_status, [ApprovalStatus::Draft, ApprovalStatus::Rejected], true)
            && $memo->inspection?->status === InspectionStatus::Open
            && in_array($actor->projectRoleFor($project), [
                ProjectRole::ProjectAdmin,
                ProjectRole::Coordinator,
                ProjectRole::Inspector,
            ], true);
    }

    private function canDecide(User $actor, Memo $memo): bool
    {
        if ($actor->isSystemAdmin()) {
            return false;
        }

        $project = $memo->project;

        if (! $project->status->canCreateDocuments()
            || ! ApprovalSetting::isMemoRequired($project)
            || $memo->approval_status !== ApprovalStatus::Pending
            || $actor->projectRoleFor($project) !== ProjectRole::ProjectHead
            || ! $actor->isEligibleMemoApprover($project)) {
            return false;
        }

        $pending = $this->pendingApproval($memo);

        return $pending !== null
            && $pending->submitted_by !== $actor->id
            && $memo->created_by !== $actor->id
            && ($memo->extra_data['last_updated_by'] ?? null) !== $actor->id
            && $memo->updated_by !== $actor->id;
    }

    private function assertCanDecide(User $actor, Memo $memo): void
    {
        if (! $this->canDecide($actor, $memo)) {
            throw ValidationException::withMessages([
                'approval' => 'Pengguna ini tidak berhak memutuskan pengajuan memo ini.',
            ]);
        }
    }

    private function pendingApproval(Memo $memo): ?Approval
    {
        return Approval::query()
            ->where('approvable_type', $memo->getMorphClass())
            ->where('approvable_id', $memo->getKey())
            ->where('status', ApprovalDecision::Pending->value)
            ->latest('id')
            ->first();
    }

    private function lockMemo(Memo $memo): Memo
    {
        return Memo::query()->whereKey($memo->getKey())->lockForUpdate()->firstOrFail();
    }

    /** @param array<string, mixed> $extra */
    private function touchMemo(Memo $memo, User $actor, array $extra): void
    {
        $data = $memo->extra_data ?? [];
        $data['last_updated_by'] = $actor->id;

        foreach ($extra as $key => $value) {
            if ($value === null) {
                unset($data[$key]);
            } else {
                $data[$key] = $value;
            }
        }

        $memo->extra_data = $data;
        $memo->updated_by = $actor->id;
        $memo->save();
    }

    /** @return array<string, mixed> */
    private function approverSnapshot(User $actor, Memo $memo): array
    {
        $membership = $memo->project->users()->whereKey($actor->id)->first();

        return [
            'approver_name' => $actor->name,
            'approver_position' => $membership?->pivot->position_title ?? $actor->position_title,
            'approver_job_title' => $actor->position_title,
            'approver_job_title_level' => $actor->job_title_level,
        ];
    }
}
