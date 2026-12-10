<?php

namespace App\Policies;

use App\Enums\ProjectRole;
use App\Models\Project;
use App\Models\User;
use App\Services\ActiveProjectService;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->projects()->exists();
    }

    public function view(User $user, Project $project): bool
    {
        return $user->projects()->whereKey($project->getKey())->exists();
    }

    /** Hanya admin sistem (Gate::before) yang membuat proyek. */
    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Project $project): bool
    {
        return false;
    }

    public function archive(User $user, Project $project): bool
    {
        return false;
    }

    public function restore(User $user, Project $project): bool
    {
        return false;
    }

    public function setup(User $user, Project $project): bool
    {
        return $this->isActiveProjectAdmin($user, $project);
    }

    public function activate(User $user, Project $project): bool
    {
        return $this->isActiveProjectAdmin($user, $project);
    }

    public function manageMembers(User $user, Project $project): bool
    {
        return $this->isActiveProjectAdmin($user, $project);
    }

    public function manageConfiguration(User $user, Project $project): bool
    {
        return $this->isActiveProjectAdmin($user, $project);
    }

    private function isActiveProjectAdmin(User $user, Project $project): bool
    {
        $activeProject = app(ActiveProjectService::class)->current($user);

        return $activeProject?->id === $project->id
            && $user->hasProjectRole($project, ProjectRole::ProjectAdmin);
    }
}
