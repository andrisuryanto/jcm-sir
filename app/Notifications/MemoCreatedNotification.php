<?php

namespace App\Notifications;

use App\Enums\NotificationEvent;
use App\Models\Memo;
use App\Models\User;

final class MemoCreatedNotification extends Phase6Notification
{
    public static function make(Memo $memo, User $actor): self
    {
        $document = $memo->document_number ?? 'Memo #'.$memo->getKey();

        return new self(
            event: NotificationEvent::MemoCreated,
            project: $memo->project,
            subjectType: $memo->getMorphClass(),
            subjectId: (int) $memo->getKey(),
            actorId: (int) $actor->getKey(),
            actorName: $actor->name,
            title: 'Memo dibuat dari SIR Anda',
            body: $actor->name.' membuat '.$document.' dari SIR Anda.',
            documentNumber: $document,
            routeName: 'memos.show',
            routeParameters: ['memo' => $memo->getKey()],
            icon: 'file-plus',
            tone: 'info',
        );
    }
}
