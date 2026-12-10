<?php

namespace App\Enums;

enum NotificationEvent: string
{
    case MemoSubmitted = 'memo.submitted';
    case MemoApproved = 'memo.approved';
    case MemoRejected = 'memo.rejected';
    case InspectionReopened = 'inspection.reopened';
    case DocumentClosed = 'document.closed';
    case MemoUpdated = 'memo.updated';
    case MemoCreated = 'memo.created';
    case InspectionGroupMoved = 'inspection.group_moved';
}
