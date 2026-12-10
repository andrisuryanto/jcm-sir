<?php

namespace App\Policies;

use App\Enums\ProjectRole;
use App\Models\Approval;
use App\Models\Project;
use App\Models\User;
use App\Services\ActiveProjectService;

class ApprovalPolicy
{
    public function viewAny(User $user): bool
    {
        $project = app(ActiveProjectService::class)->current($user);

        return $project !== null && $this->isEligibleHead($user, $project);
    }

    public function view(User $user, Approval $approval): bool
    {
        $project = app(ActiveProjectService::class)->current($user);

        return $project?->id === $approval->project_id
            && $this->isEligibleHead($user, $approval->project);
    }

    private function isEligibleHead(User $user, Project $project): bool
    {
        return ! $user->isSystemAdmin()
            && $user->projectRoleFor($project) === ProjectRole::ProjectHead
            && $user->isEligibleMemoApprover($project);
    }
}
