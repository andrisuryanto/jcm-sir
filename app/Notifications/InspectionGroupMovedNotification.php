<?php

namespace App\Notifications;

use App\Enums\NotificationEvent;
use App\Models\Inspection;
use App\Models\InspectionGroup;
use App\Models\User;
use InvalidArgumentException;

final class InspectionGroupMovedNotification extends Phase6Notification
{
    public static function make(Inspection $inspection, InspectionGroup $group, User $actor): self
    {
        if ($group->project_id !== $inspection->project_id) {
            throw new InvalidArgumentException('Group must belong to the inspection project.');
        }

        return new self(
            event: NotificationEvent::InspectionGroupMoved,
            project: $inspection->project,
            subjectType: $inspection->getMorphClass(),
            subjectId: (int) $inspection->getKey(),
            actorId: (int) $actor->getKey(),
            actorName: $actor->name,
            title: 'SIR dipindahkan',
            body: $actor->name.' memindahkan '.$inspection->document_number.' ke kelompok '.$group->name.'.',
            documentNumber: $inspection->document_number,
            routeName: 'findings.show',
            routeParameters: ['inspection' => $inspection->getKey()],
            icon: 'folder-move',
            tone: 'info',
            extra: ['group_name' => $group->name],
        );
    }
}
