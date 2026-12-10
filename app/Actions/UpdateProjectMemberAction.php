<?php

namespace App\Actions;

use App\Enums\LeadershipRole;
use App\Enums\ProjectMemberAction;
use App\Enums\ProjectRole;
use App\Models\ApprovalSetting;
use App\Models\Project;
use App\Models\ProjectMemberLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateProjectMemberAction
{
    /** @param array<string, mixed> $data */
    public function execute(User $actor, Project $project, User $target, array $data): void
    {
        DB::transaction(function () use ($actor, $project, $target, $data): void {
            $lockedTarget = User::query()->whereKey($target->getKey())->lockForUpdate()->firstOrFail();
            $membership = $project->users()->whereKey($lockedTarget->getKey())->first();

            abort_unless($membership !== null, 404);

            $currentRole = $membership->pivot->role;
            $newRole = ProjectRole::from((string) $data['role']);
            $jobTitleLevel = array_key_exists('job_title_level', $data)
                ? ($data['job_title_level'] === null ? null : (int) $data['job_title_level'])
                : $lockedTarget->job_title_level;
            $leadershipRole = array_key_exists('leadership_role', $data)
                ? ($data['leadership_role'] === null || $data['leadership_role'] === ''
                    ? null
                    : LeadershipRole::from((string) $data['leadership_role']))
                : $lockedTarget->leadership_role;

            $candidate = $lockedTarget->replicate();
            $candidate->job_title_level = $jobTitleLevel;
            $candidate->leadership_role = $leadershipRole;

            if ($newRole->isProjectHead() && ! $candidate->canBeProjectHead()) {
                throw ValidationException::withMessages([
                    'role' => 'Project head harus level 3 dengan leadership_role project_head atau project_deputy.',
                ]);
            }

            if ($currentRole->isProjectAdmin()
                && ! $newRole->isProjectAdmin()
                && $this->countProjectAdmins($project) <= 1) {
                throw ValidationException::withMessages([
                    'role' => 'Tunjuk Admin Proyek lain sebelum menurunkan Admin Proyek terakhir.',
                ]);
            }

            $headNoLongerEligible = $currentRole->isProjectHead()
                && (! $newRole->isProjectHead() || ! $candidate->canBeProjectHead());

            if ($headNoLongerEligible
                && ApprovalSetting::isMemoRequired($project)
                && $this->countProjectHeads($project) <= 1) {
                throw ValidationException::withMessages([
                    'role' => 'Tunjuk project_head lain sebelum menurunkan project_head terakhir.',
                ]);
            }

            $from = [
                'nrp' => $lockedTarget->nrp,
                'name' => $lockedTarget->name,
                'email' => $lockedTarget->email,
                'position_title' => $membership->pivot->position_title,
                'job_title_level' => $lockedTarget->job_title_level,
                'leadership_role' => $lockedTarget->leadership_role?->value,
                'role' => $currentRole->value,
            ];

            $lockedTarget->update([
                'nrp' => User::normalizeNrp((string) $data['nrp']),
                'name' => (string) $data['name'],
                'email' => blank($data['email'] ?? null) ? null : (string) $data['email'],
                'job_title_level' => $jobTitleLevel,
                'leadership_role' => $leadershipRole?->value,
            ]);

            $project->users()->updateExistingPivot($lockedTarget->getKey(), [
                'role' => $newRole->value,
            ]);

            ProjectMemberLog::record($project, $lockedTarget, $actor, ProjectMemberAction::MemberUpdated, [
                'from' => $from,
                'to' => [
                    'nrp' => $lockedTarget->nrp,
                    'name' => $lockedTarget->name,
                    'email' => $lockedTarget->email,
                    'position_title' => $membership->pivot->position_title,
                    'job_title_level' => $jobTitleLevel,
                    'leadership_role' => $leadershipRole?->value,
                    'role' => $newRole->value,
                ],
            ]);
        });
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
