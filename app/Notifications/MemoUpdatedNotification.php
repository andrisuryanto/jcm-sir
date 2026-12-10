<?php

namespace App\Notifications;

use App\Enums\NotificationEvent;
use App\Models\Memo;
use App\Models\User;

final class MemoUpdatedNotification extends Phase6Notification
{
    public static function make(Memo $memo, User $actor): self
    {
        $document = $memo->document_number ?? 'Memo #'.$memo->getKey();

        return new self(
            event: NotificationEvent::MemoUpdated,
            project: $memo->project,
            subjectType: $memo->getMorphClass(),
            subjectId: (int) $memo->getKey(),
            actorId: (int) $actor->getKey(),
            actorName: $actor->name,
            title: 'Memo diubah',
            body: $actor->name.' mengubah isi '.$document.'.',
            documentNumber: $document,
            routeName: 'memos.show',
            routeParameters: ['memo' => $memo->getKey()],
            icon: 'pencil',
            tone: 'info',
        );
    }
}
