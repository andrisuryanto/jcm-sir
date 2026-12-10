<?php

namespace App\Services;

use App\Enums\NotificationEvent;
use App\Models\Approval;
use App\Models\Inspection;
use App\Models\InspectionGroup;
use App\Models\Memo;
use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Collection;

class NotificationRecipientResolver
{
    public function __construct(private readonly Container $container) {}

    public function resolve(
        NotificationEvent $event,
        Approval|Memo|Inspection $subject,
        User $actor,
        ?InspectionGroup $group = null,
    ): Collection {
        $project = $this->projectFor($subject);

        if ($project === null) {
            return collect();
        }

        $recipients = match ($event) {
            NotificationEvent::MemoSubmitted, NotificationEvent::MemoApproved, NotificationEvent::MemoRejected => $subject instanceof Approval
                ? $this->approvalRecipients($event, $subject)
                : collect(),
            NotificationEvent::MemoUpdated => $subject instanceof Memo
                ? $this->usersByIds([$subject->created_by])
                : collect(),
            NotificationEvent::MemoCreated => $subject instanceof Memo
                ? $this->usersByIds([$subject->inspection?->created_by])
                : collect(),
            NotificationEvent::InspectionReopened => $subject instanceof Inspection
                ? $this->groupRecipients($subject, $subject->group)
                : collect(),
            NotificationEvent::DocumentClosed => $this->usersByIds([$subject->created_by]),
            NotificationEvent::InspectionGroupMoved => $subject instanceof Inspection
                ? $this->groupRecipients($subject, $group)
                : collect(),
        };

        return $recipients
            ->filter(fn (?User $user): bool => $user !== null)
            ->filter(fn (User $user): bool => $this->isEligible($user, $project, $actor))
            ->unique(fn (User $user): int => (int) $user->getKey())
            ->values();
    }

    /** @return Collection<int, User> */
    private function approvalRecipients(NotificationEvent $event, Approval $approval): Collection
    {
        $memo = $approval->approvable;

        if (! $memo instanceof Memo) {
            return collect();
        }

        if ($event === NotificationEvent::MemoSubmitted) {
            $approvals = $this->container->make(ApprovalService::class);

            return $memo->project->users()
                ->where('users.is_active', true)
                ->get()
                ->filter(fn (User $user): bool => $approvals->canApprove($user, $memo));
        }

        return $this->usersByIds([
            $memo->created_by,
            $approval->submitted_by,
            $memo->updated_by ?? $memo->extra_data['last_updated_by'] ?? null,
        ]);
    }

    private function groupRecipients(Inspection $inspection, ?InspectionGroup $group): Collection
    {
        $ids = [$inspection->created_by];

        if ($group !== null) {
            $ids = array_merge($ids, $group->users()->pluck('users.id')->all());
        }

        return $this->usersByIds($ids);
    }

    /** @param array<int, mixed> $ids
     * @return Collection<int, User>
     */
    private function usersByIds(array $ids): Collection
    {
        return collect($ids)
            ->filter(fn (mixed $id): bool => $id !== null)
            ->unique()
            ->map(fn (mixed $id): ?User => User::query()->find((int) $id))
            ->filter(fn (?User $user): bool => $user !== null);
    }

    private function isEligible(User $user, Project $project, User $actor): bool
    {
        return (int) $user->getKey() !== (int) $actor->getKey()
            && $user->is_active === true
            && $project->users()->whereKey($user->getKey())->exists();
    }

    private function projectFor(Approval|Memo|Inspection $subject): ?Project
    {
        if ($subject instanceof Approval) {
            return $subject->project ?? ($subject->approvable instanceof Memo ? $subject->approvable->project : null);
        }

        return $subject->project;
    }
}
