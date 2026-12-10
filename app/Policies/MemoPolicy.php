<?php

namespace App\Policies;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStatus;
use App\Enums\InspectionStatus;
use App\Enums\MemoStatus;
use App\Enums\ProjectRole;
use App\Models\Approval;
use App\Models\ApprovalSetting;
use App\Models\Memo;
use App\Models\User;
use App\Services\ActiveProjectService;
use App\Services\InspectionGroupService;

class MemoPolicy
{
    public function __construct(private readonly InspectionGroupService $groups) {}

    public function viewAny(User $user): bool
    {
        return $user->projects()->exists();
    }

    public function view(User $user, Memo $memo): bool
    {
        return $user->projects()->whereKey($memo->project_id)->exists();
    }

    /** BP-10 + Phase 3: proyek aktif, peran pembuat dokumen, dan kelompok aktif tersedia. */
    public function create(User $user): bool
    {
        $project = app(ActiveProjectService::class)->current($user);

        return $project !== null
            && $project->status->canCreateDocuments()
            && $user->projectRoleFor($project)?->canCreateDocument() === true
            && $this->groups->defaultGroupFor($user, $project) !== null;
    }

    public function update(User $user, Memo $memo): bool
    {
        if (! in_array($memo->approval_status, [ApprovalStatus::Draft, ApprovalStatus::Rejected], true)) {
            return false;
        }

        return $this->manage($user, $memo);
    }

    public function submit(User $user, Memo $memo): bool
    {
        return $this->canSubmit($user, $memo);
    }

    public function cancelSubmission(User $user, Memo $memo): bool
    {
        if ($user->isSystemAdmin()
            || ! $this->view($user, $memo)
            || $memo->approval_status !== ApprovalStatus::Pending) {
            return false;
        }

        $project = $memo->project;

        if (! $project->status->canCreateDocuments()
            || ! ApprovalSetting::isMemoRequired($project)
            || $memo->inspection?->status !== InspectionStatus::Open
            || ! in_array($user->projectRoleFor($project), [
                ProjectRole::ProjectAdmin,
                ProjectRole::Coordinator,
                ProjectRole::Inspector,
            ], true)) {
            return false;
        }

        $pending = $this->pendingApproval($memo);

        return $pending?->submitted_by === $user->id;
    }

    public function approve(User $user, Memo $memo): bool
    {
        return $this->canDecide($user, $memo);
    }

    public function reject(User $user, Memo $memo): bool
    {
        return $this->canDecide($user, $memo);
    }

    public function markReceived(User $user, Memo $memo): bool
    {
        return $this->manage($user, $memo)
            && $memo->status === MemoStatus::Open
            && $memo->received_at === null;
    }

    public function close(User $user, Memo $memo): bool
    {
        return $this->manage($user, $memo)
            && $memo->status === MemoStatus::Open
            && $memo->received_at !== null;
    }

    public function delete(User $user, Memo $memo): bool
    {
        return false;
    }

    public function restore(User $user, Memo $memo): bool
    {
        return false;
    }

    public function forceDelete(User $user, Memo $memo): bool
    {
        return false;
    }

    private function canSubmit(User $user, Memo $memo): bool
    {
        if ($user->isSystemAdmin() || ! $this->view($user, $memo)) {
            return false;
        }

        $project = $memo->project;

        if (! $project->status->canCreateDocuments()
            || ! ApprovalSetting::isMemoRequired($project)
            || $memo->inspection?->status !== InspectionStatus::Open
            || ! in_array($memo->approval_status, [ApprovalStatus::Draft, ApprovalStatus::Rejected], true)) {
            return false;
        }

        return $user->projectRoleFor($project)?->canCreateDocument() === true
            && $this->groups->canManage($user, $memo->inspection);
    }

    private function canDecide(User $user, Memo $memo): bool
    {
        if ($user->isSystemAdmin() || ! $this->view($user, $memo)) {
            return false;
        }

        $project = $memo->project;

        if (! $project->status->canCreateDocuments()
            || ! ApprovalSetting::isMemoRequired($project)
            || $memo->approval_status !== ApprovalStatus::Pending
            || $user->projectRoleFor($project) !== ProjectRole::ProjectHead
            || ! $user->isEligibleMemoApprover($project)) {
            return false;
        }

        $pending = $this->pendingApproval($memo);

        return $pending !== null
            && $pending->submitted_by !== $user->id
            && $memo->created_by !== $user->id
            && ($memo->extra_data['last_updated_by'] ?? null) !== $user->id
            && $memo->updated_by !== $user->id;
    }

    private function pendingApproval(Memo $memo): ?Approval
    {
        return Approval::query()
            ->where('approvable_type', $memo->getMorphClass())
            ->where('approvable_id', $memo->id)
            ->where('status', ApprovalDecision::Pending->value)
            ->latest('id')
            ->first();
    }

    private function manage(User $user, Memo $memo): bool
    {
        if (! $this->view($user, $memo)) {
            return false;
        }

        $project = $memo->project;

        return $project->status->canCreateDocuments()
            && $user->projectRoleFor($project)?->canCreateDocument() === true
            && $memo->inspection !== null
            && $this->groups->canManage($user, $memo->inspection);
    }
}
