<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ActivityLogService
{
    /** @param array<string, mixed> $changes */
    public function record(
        Project $project,
        Model $subject,
        User $actor,
        string $action,
        array $changes = [],
    ): void {
        ActivityLog::create([
            'project_id' => $project->id,
            'actor_id' => $actor->id,
            'action' => $action,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'changes' => $changes === [] ? null : $changes,
        ]);
    }
}
