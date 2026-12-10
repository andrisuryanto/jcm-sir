<?php

namespace App\Policies;

use App\Enums\ProjectRole;
use App\Models\User;
use App\Services\ActiveProjectService;

class UserPolicy
{
    /** Hanya admin sistem (Gate::before) yang mengelola akun lintas proyek. */
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, User $model): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, User $model): bool
    {
        return false;
    }

    public function deactivate(User $user, User $model): bool
    {
        return false;
    }

    public function activate(User $user, User $model): bool
    {
        return false;
    }

    /** BP-07 + BP-08: Admin Proyek hanya mereset akun belum pernah login di proyek aktifnya. */
    public function resetPassword(User $user, User $model): bool
    {
        $activeProject = app(ActiveProjectService::class)->current($user);

        return $activeProject !== null
            && $user->hasProjectRole($activeProject, ProjectRole::ProjectAdmin)
            && $model->last_login_at === null
            && $activeProject->users()->whereKey($model->getKey())->exists();
    }
}
