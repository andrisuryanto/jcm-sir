<?php

namespace App\Services;

use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class ActiveProjectService
{
    public const SESSION_KEY = 'active_project_id';

    /** Proyek aktif dipilih dari sesi; fallback ke proyek aktif pertama yang bisa dipakai. */
    public function current(?User $user = null): ?Project
    {
        $user ??= $this->authenticatedUser();

        if ($user === null) {
            return null;
        }

        $projects = $user->projects()->get();
        if ($projects->isEmpty()) {
            session()->forget(self::SESSION_KEY);

            return null;
        }

        $selectedId = session(self::SESSION_KEY);
        $selected = $selectedId === null
            ? null
            : $projects->firstWhere('id', (int) $selectedId);

        if ($selected !== null && $this->isSelectable($selected, $user)) {
            return $selected;
        }

        $project = $this->selectableProjects($user)->first() ?? $projects->first();
        session([self::SESSION_KEY => $project->id]);

        return $project;
    }

    /** @return Collection<int, Project> */
    public function selectableProjects(?User $user = null): Collection
    {
        $user ??= $this->authenticatedUser();

        if ($user === null) {
            return collect();
        }

        return $user->projects()->get()->filter(
            fn (Project $project) => $this->isSelectable($project, $user),
        )->values();
    }

    public function set(Project $project, ?User $user = null): void
    {
        $user ??= $this->authenticatedUser();

        abort_unless($user !== null && $this->isSelectable($project, $user), 403);

        session([self::SESSION_KEY => $project->id]);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    private function authenticatedUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }

    private function isSelectable(Project $project, User $user): bool
    {
        if ($project->status->isActive()) {
            return true;
        }

        // Admin Proyek perlu masuk ke proyek berstatus setup untuk menyelesaikan wizard.
        return $project->status->isSetup()
            && $user->projectRoleFor($project)?->isProjectAdmin() === true;
    }
}
