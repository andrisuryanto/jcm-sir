<?php

namespace App\Actions;

use App\Enums\ProjectMemberAction;
use App\Models\Project;
use App\Models\ProjectMemberLog;
use App\Models\User;
use App\Services\TemporaryPasswordService;
use Illuminate\Validation\ValidationException;

class ResetPasswordAction
{
    public function __construct(private readonly TemporaryPasswordService $temporaryPasswords) {}

    /** @return string Password sementara (ditampilkan sekali). */
    public function execute(User $actor, User $target, ?Project $project): string
    {
        // BP-08: Admin Proyek hanya boleh mereset akun yang belum pernah login.
        if (! $actor->isSystemAdmin() && $target->last_login_at !== null) {
            throw ValidationException::withMessages([
                'user' => 'Akun ini sudah pernah login. Hubungi admin sistem untuk reset password.',
            ]);
        }

        $temporaryPassword = $this->temporaryPasswords->generate($target->nrp);

        $target->forceFill([
            'password' => $temporaryPassword,
            'must_change_password' => true,
        ])->save();

        ProjectMemberLog::record($project, $target, $actor, ProjectMemberAction::PasswordReset, [
            'scope' => $project?->id === null ? 'system' : 'project',
        ]);

        return $temporaryPassword;
    }
}
