<?php

namespace App\Actions;

use App\Enums\ProjectMemberAction;
use App\Enums\SystemRole;
use App\Models\ProjectMemberLog;
use App\Models\User;
use App\Services\TemporaryPasswordService;

class CreateAccountAction
{
    public function __construct(private readonly TemporaryPasswordService $temporaryPasswords) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{user: User, temporary_password: string}
     */
    public function execute(User $actor, array $data): array
    {
        $nrp = User::normalizeNrp((string) $data['nrp']);
        $temporaryPassword = $this->temporaryPasswords->generate($nrp);

        $user = User::create([
            'nrp' => $nrp,
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'password' => $temporaryPassword,
            'system_role' => SystemRole::User,
            'position_title' => $data['position_title'] ?? null,
            'job_title_level' => $data['job_title_level'] ?? null,
            'leadership_role' => $data['leadership_role'] ?? null,
            'is_active' => true,
            'must_change_password' => true,
            'created_by' => $actor->id,
        ]);

        ProjectMemberLog::record(
            null,
            $user,
            $actor,
            ProjectMemberAction::AccountCreated,
            ['nrp' => $nrp],
        );

        return ['user' => $user, 'temporary_password' => $temporaryPassword];
    }
}
