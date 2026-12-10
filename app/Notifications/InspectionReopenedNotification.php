<?php

namespace App\Notifications;

use App\Enums\NotificationEvent;
use App\Models\Inspection;
use App\Models\User;

final class InspectionReopenedNotification extends Phase6Notification
{
    public static function make(Inspection $inspection, User $actor, string $reason): self
    {
        return new self(
            event: NotificationEvent::InspectionReopened,
            project: $inspection->project,
            subjectType: $inspection->getMorphClass(),
            subjectId: (int) $inspection->getKey(),
            actorId: (int) $actor->getKey(),
            actorName: $actor->name,
            title: 'SIR dibuka kembali',
            body: $actor->name.' membuka kembali '.$inspection->document_number.'.',
            documentNumber: $inspection->document_number,
            routeName: 'findings.show',
            routeParameters: ['inspection' => $inspection->getKey()],
            icon: 'rotate-ccw',
            tone: 'action',
            extra: ['reason' => $reason],
        );
    }
}
