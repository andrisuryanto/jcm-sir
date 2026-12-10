<?php

namespace App\Notifications;

use App\Enums\NotificationEvent;
use App\Models\Inspection;
use App\Models\Memo;
use App\Models\User;

final class DocumentClosedNotification extends Phase6Notification
{
    public static function make(Memo|Inspection $subject, User $actor, ?string $closingNote = null): self
    {
        $isMemo = $subject instanceof Memo;
        $document = $isMemo
            ? ($subject->document_number ?? 'Memo #'.$subject->getKey())
            : $subject->document_number;

        return new self(
            event: NotificationEvent::DocumentClosed,
            project: $subject->project,
            subjectType: $subject->getMorphClass(),
            subjectId: (int) $subject->getKey(),
            actorId: (int) $actor->getKey(),
            actorName: $actor->name,
            title: $isMemo ? 'Memo ditutup' : 'SIR ditutup',
            body: $actor->name.' menutup '.$document.'.',
            documentNumber: $document,
            routeName: $isMemo ? 'memos.show' : 'findings.show',
            routeParameters: [$isMemo ? 'memo' : 'inspection' => $subject->getKey()],
            icon: 'lock',
            tone: 'info',
            extra: ['closing_note' => $closingNote],
        );
    }
}
