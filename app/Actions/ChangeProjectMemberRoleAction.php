<?php

namespace App\Actions;

use App\Enums\ProjectMemberAction;
use App\Enums\ProjectRole;
use App\Models\ApprovalSetting;
use App\Models\Project;
use App\Models\ProjectMemberLog;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ChangeProjectMemberRoleAction
{
    /** @param array<string, mixed> $data */
    public function execute(User $actor, Project $project, User $target, array $data): void
    {
        $newRole = ProjectRole::from((string) $data['role']);
        $membership = $project->users()->whereKey($target->id)->first();
        $currentRole = $membership?->pivot->role;

        abort_unless($currentRole !== null, 404);

        if ($newRole->isProjectHead() && ! $target->canBeProjectHead()) {
            throw ValidationException::withMessages([
                'role' => 'Project head harus level 3 dengan leadership_role project_head atau project_deputy.',
            ]);
        }

        // BP-11: Admin Proyek terakhir tidak boleh diturunkan perannya.
        if ($currentRole->isProjectAdmin()
            && ! $newRole->isProjectAdmin()
            && $this->countProjectAdmins($project) <= 1) {
            throw ValidationException::withMessages([
                'role' => 'Tunjuk Admin Proyek lain sebelum menurunkan Admin Proyek terakhir.',
            ]);
        }

        // BA-14: project_head terakhir tidak boleh diturunkan saat approval wajib.
        if ($currentRole->isProjectHead()
            && ! $newRole->isProjectHead()
            && ApprovalSetting::isMemoRequired($project)
            && $this->countProjectHeads($project) <= 1) {
            throw ValidationException::withMessages([
                'role' => 'Tunjuk project_head lain sebelum menurunkan project_head terakhir.',
            ]);
        }

        $project->users()->updateExistingPivot($target->id, [
            'role' => $newRole->value,
            'position_title' => $data['position_title'] ?? $membership->pivot->position_title,
        ]);

        ProjectMemberLog::record($project, $target, $actor, ProjectMemberAction::RoleChanged, [
            'from' => ['role' => $currentRole->value],
            'to' => ['role' => $newRole->value, 'position_title' => $data['position_title'] ?? null],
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
