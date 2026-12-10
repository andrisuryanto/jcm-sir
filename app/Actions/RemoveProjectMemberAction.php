<?php

namespace App\Actions;

use App\Enums\ProjectMemberAction;
use App\Enums\ProjectRole;
use App\Models\ApprovalSetting;
use App\Models\Project;
use App\Models\ProjectMemberLog;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class RemoveProjectMemberAction
{
    public function execute(User $actor, Project $project, User $target): void
    {
        $currentRole = $target->projectRoleFor($project);

        // BP-11: Admin Proyek terakhir tidak boleh dikeluarkan.
        if ($currentRole?->isProjectAdmin() === true && $this->countProjectAdmins($project) <= 1) {
            throw ValidationException::withMessages([
                'member' => 'Tunjuk Admin Proyek lain sebelum mengeluarkan Admin Proyek terakhir.',
            ]);
        }

        // BA-14: project_head terakhir tidak boleh dikeluarkan saat approval wajib.
        if ($currentRole?->isProjectHead() === true
            && ApprovalSetting::isMemoRequired($project)
            && $this->countProjectHeads($project) <= 1) {
            throw ValidationException::withMessages([
                'member' => 'Tunjuk project_head lain sebelum mengeluarkan project_head terakhir.',
            ]);
        }

        $project->users()->detach($target->id);

        ProjectMemberLog::record($project, $target, $actor, ProjectMemberAction::MemberRemoved, [
            'role' => $currentRole?->value,
        ]);
    }

    private function countProjectAdmins(Project $project): int
    {
        return (int) $project->users()
            ->wherePivot('role', ProjectRole::ProjectAdmin->value)
            ->count();
    }

    private function countProjectHeads(Project $project): int
    {
        return (int) $project->users()
            ->wherePivot('role', ProjectRole::ProjectHead->value)
            ->count();
    }
}
