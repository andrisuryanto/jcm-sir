<?php

namespace App\Policies;

use App\Enums\InspectionStatus;
use App\Enums\ProjectRole;
use App\Models\Inspection;
use App\Models\User;
use App\Services\ActiveProjectService;
use App\Services\InspectionGroupService;

class InspectionPolicy
{
    public function __construct(private readonly InspectionGroupService $groups) {}

    public function viewAny(User $user): bool
    {
        return $user->projects()->exists();
    }

    public function view(User $user, Inspection $inspection): bool
    {
        return $user->projects()->whereKey($inspection->project_id)->exists();
    }

    /** Phase 5: proyek aktif, peran pembuat dokumen, dan kelompok aktif tersedia. */
    public function create(User $user): bool
    {
        $project = app(ActiveProjectService::class)->current($user);

        return $project !== null
            && $project->status->canCreateDocuments()
            && $user->projectRoleFor($project)?->canCreateDocument() === true
            && $this->groups->defaultGroupFor($user, $project) !== null;
    }

    public function update(User $user, Inspection $inspection): bool
    {
        return $this->manage($user, $inspection);
    }

    public function close(User $user, Inspection $inspection): bool
    {
        return $this->manage($user, $inspection)
            && $inspection->status === InspectionStatus::Open;
    }

    public function reopen(User $user, Inspection $inspection): bool
    {
        return $this->isCoordinator($user, $inspection)
            && $inspection->status === InspectionStatus::Closed;
    }

    public function moveGroup(User $user, Inspection $inspection): bool
    {
        return $this->isCoordinator($user, $inspection);
    }

    public function delete(User $user, Inspection $inspection): bool
    {
        return false;
    }

    public function restore(User $user, Inspection $inspection): bool
    {
        return false;
    }

    public function forceDelete(User $user, Inspection $inspection): bool
    {
        return false;
    }

    private function manage(User $user, Inspection $inspection): bool
    {
        if (! $this->view($user, $inspection)) {
            return false;
        }

        $project = $inspection->project;

        return $project->status->canCreateDocuments()
            && $user->projectRoleFor($project)?->canCreateDocument() === true
            && $this->groups->canManage($user, $inspection);
    }

    private function isCoordinator(User $user, Inspection $inspection): bool
    {
        return $this->view($user, $inspection)
            && $inspection->project->status->canCreateDocuments()
            && $user->projectRoleFor($inspection->project) === ProjectRole::Coordinator;
    }
}
