<?php

namespace App\Services;

use App\Enums\NotificationEvent;
use App\Models\Approval;
use App\Models\Inspection;
use App\Models\InspectionGroup;
use App\Models\Memo;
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
use App\Notifications\Phase6Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use InvalidArgumentException;

class NotificationResolver
{
    private const MERGE_WINDOW_MINUTES = 10;

    public function __construct(private readonly NotificationRecipientResolver $recipients) {}

    /** @param array<string, mixed> $context */
    public function send(
        NotificationEvent $event,
        Model $subject,
        User $actor,
        ?InspectionGroup $group = null,
        array $context = [],
    ): int {
        $resolvable = $this->resolvableSubject($event, $subject);
        $notification = $this->notificationFor($event, $resolvable, $actor, $group, $context);

        return $this->store(
            $event,
            $subject,
            $actor,
            $notification->toDatabase($actor),
            $notification::class,
            $group,
        );
    }

    /** @param array<string, mixed> $data */
    public function store(
        NotificationEvent $event,
        Model $subject,
        User $actor,
        array $data,
        string $type,
        ?InspectionGroup $group = null,
    ): int {
        $resolvable = $this->resolvableSubject($event, $subject);
        $recipientUsers = $this->recipients->resolve($event, $resolvable, $actor, $group);

        if ($recipientUsers->isEmpty()) {
            return 0;
        }

        $project = $this->projectFor($resolvable);
        [$subjectType, $subjectId] = $this->subjectFor($resolvable);
        $now = now();
        $data['actor_id'] = $actor->getKey();
        $created = 0;

        foreach ($recipientUsers as $recipient) {
            $existing = DatabaseNotification::query()
                ->where('notifiable_type', $recipient->getMorphClass())
                ->where('notifiable_id', $recipient->getKey())
                ->where('event', $event->value)
                ->where('subject_type', $subjectType)
                ->where('subject_id', $subjectId)
                ->whereNull('read_at')
                ->where('created_at', '>=', $now->copy()->subMinutes(self::MERGE_WINDOW_MINUTES))
                ->get()
                ->first(fn (DatabaseNotification $notification): bool => ($notification->data['actor_id'] ?? null) === $actor->getKey());

            if ($existing !== null) {
                $existing->update([
                    'data' => $data,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                continue;
            }

            DatabaseNotification::create([
                'id' => (string) Str::uuid(),
                'type' => $type,
                'notifiable_type' => $recipient->getMorphClass(),
                'notifiable_id' => $recipient->getKey(),
                'data' => $data,
                'project_id' => $project?->getKey(),
                'event' => $event->value,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $created++;
        }

        return $created;
    }

    public function complete(NotificationEvent $event, Model $subject): int
    {
        if ($event !== NotificationEvent::MemoSubmitted) {
            return 0;
        }

        $memo = $this->memoFor($subject);

        if ($memo === null) {
            return 0;
        }

        return DatabaseNotification::query()
            ->where('event', NotificationEvent::MemoSubmitted->value)
            ->where('subject_type', $memo->getMorphClass())
            ->where('subject_id', $memo->getKey())
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);
    }

    private function resolvableSubject(NotificationEvent $event, Model $subject): Approval|Memo|Inspection
    {
        if (! $subject instanceof Approval && ! $subject instanceof Memo && ! $subject instanceof Inspection) {
            throw new InvalidArgumentException('Unsupported notification subject.');
        }

        if (in_array($event, [
            NotificationEvent::MemoSubmitted,
            NotificationEvent::MemoApproved,
            NotificationEvent::MemoRejected,
        ], true) && $subject instanceof Memo) {
            return $subject->approvals()->latest('round')->first() ?? $subject;
        }

        return $subject;
    }

    /** @return array{0: string, 1: int} */
    private function subjectFor(Approval|Memo|Inspection $subject): array
    {
        if ($subject instanceof Approval) {
            return [$subject->approvable_type, (int) $subject->approvable_id];
        }

        return [$subject->getMorphClass(), (int) $subject->getKey()];
    }

    private function projectFor(Approval|Memo|Inspection $subject): ?Project
    {
        if ($subject instanceof Approval) {
            return $subject->project ?? ($subject->approvable instanceof Memo ? $subject->approvable->project : null);
        }

        return $subject->project;
    }

    /** @param array<string, mixed> $context */
    private function notificationFor(
        NotificationEvent $event,
        Approval|Memo|Inspection $subject,
        User $actor,
        ?InspectionGroup $group,
        array $context,
    ): Phase6Notification {
        return match ($event) {
            NotificationEvent::MemoSubmitted => MemoSubmittedNotification::make($this->approvalSubject($subject), $actor),
            NotificationEvent::MemoApproved => MemoApprovedNotification::make($this->approvalSubject($subject), $actor),
            NotificationEvent::MemoRejected => MemoRejectedNotification::make($this->approvalSubject($subject), $actor),
            NotificationEvent::InspectionReopened => InspectionReopenedNotification::make(
                $this->inspectionSubject($subject),
                $actor,
                (string) ($context['reason'] ?? ''),
            ),
            NotificationEvent::DocumentClosed => DocumentClosedNotification::make(
                $this->documentSubject($subject),
                $actor,
                isset($context['closing_note']) ? (string) $context['closing_note'] : null,
            ),
            NotificationEvent::MemoUpdated => MemoUpdatedNotification::make($this->memoSubject($subject), $actor),
            NotificationEvent::MemoCreated => MemoCreatedNotification::make($this->memoSubject($subject), $actor),
            NotificationEvent::InspectionGroupMoved => InspectionGroupMovedNotification::make(
                $this->inspectionSubject($subject),
                $this->groupSubject($group, $this->inspectionSubject($subject)),
                $actor,
            ),
        };
    }

    private function approvalSubject(Approval|Memo|Inspection $subject): Approval
    {
        if (! $subject instanceof Approval) {
            throw new InvalidArgumentException('Approval subject required.');
        }

        return $subject;
    }

    private function memoSubject(Approval|Memo|Inspection $subject): Memo
    {
        if (! $subject instanceof Memo) {
            throw new InvalidArgumentException('Memo subject required.');
        }

        return $subject;
    }

    private function inspectionSubject(Approval|Memo|Inspection $subject): Inspection
    {
        if (! $subject instanceof Inspection) {
            throw new InvalidArgumentException('Inspection subject required.');
        }

        return $subject;
    }

    private function documentSubject(Approval|Memo|Inspection $subject): Memo|Inspection
    {
        if (! $subject instanceof Memo && ! $subject instanceof Inspection) {
            throw new InvalidArgumentException('Document subject required.');
        }

        return $subject;
    }

    private function groupSubject(?InspectionGroup $group, Inspection $inspection): InspectionGroup
    {
        $resolved = $group ?? $inspection->group;

        if ($resolved === null) {
            throw new InvalidArgumentException('Inspection group required.');
        }

        return $resolved;
    }

    private function memoFor(Model $subject): ?Memo
    {
        if ($subject instanceof Memo) {
            return $subject;
        }

        if ($subject instanceof Approval && $subject->approvable instanceof Memo) {
            return $subject->approvable;
        }

        return null;
    }
}
