<?php

namespace App\Notifications;

use App\Enums\NotificationEvent;
use App\Models\Approval;
use App\Models\Memo;
use App\Models\User;
use InvalidArgumentException;

final class MemoSubmittedNotification extends Phase6Notification
{
    public static function make(Approval $approval, User $actor): self
    {
        $memo = $approval->approvable;

        if (! $memo instanceof Memo) {
            throw new InvalidArgumentException('Approval subject must be a memo.');
        }

        $document = $memo->document_number ?? 'Memo #'.$memo->getKey();

        return new self(
            event: NotificationEvent::MemoSubmitted,
            project: $approval->project,
            subjectType: $approval->approvable_type,
            subjectId: (int) $approval->approvable_id,
            actorId: (int) $actor->getKey(),
            actorName: $actor->name,
            title: 'Memo menunggu persetujuan',
            body: $actor->name.' mengajukan '.$document.' untuk persetujuan.',
            documentNumber: $document,
            routeName: 'approvals.show',
            routeParameters: ['approval' => $approval->getKey()],
            icon: 'clipboard-list',
            tone: 'action',
        );
    }
}
