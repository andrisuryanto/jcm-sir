<?php

namespace App\Notifications;

use App\Enums\NotificationEvent;
use App\Models\Approval;
use App\Models\Memo;
use App\Models\User;
use InvalidArgumentException;

final class MemoApprovedNotification extends Phase6Notification
{
    public static function make(Approval $approval, User $actor): self
    {
        $memo = $approval->approvable;

        if (! $memo instanceof Memo) {
            throw new InvalidArgumentException('Approval subject must be a memo.');
        }

        $document = $memo->document_number ?? 'Memo #'.$memo->getKey();

        return new self(
            event: NotificationEvent::MemoApproved,
            project: $approval->project,
            subjectType: $approval->approvable_type,
            subjectId: (int) $approval->approvable_id,
            actorId: (int) $actor->getKey(),
            actorName: $actor->name,
            title: 'Memo disetujui',
            body: $actor->name.' menyetujui '.$document.'.',
            documentNumber: $document,
            routeName: 'memos.show',
            routeParameters: ['memo' => $memo->getKey()],
            icon: 'circle-check',
            tone: 'info',
        );
    }
}
