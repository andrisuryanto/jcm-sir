<?php

namespace App\Actions;

use App\Enums\ProjectMemberAction;
use App\Enums\ProjectRole;
use App\Models\Project;
use App\Models\ProjectMemberLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignProjectAdminAction
{
    public function __construct(private readonly CreateAccountAction $createAccount) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{user: User, temporary_password: string|null}
     */
    public function execute(User $actor, Project $project, array $data): array
    {
        $nrp = User::normalizeNrp((string) $data['nrp']);
        $existingUser = User::query()->where('nrp', $nrp)->first();

        if ($existingUser !== null && ! $existingUser->canBeProjectMember()) {
            throw ValidationException::withMessages([
                'nrp' => 'Jabatan level 1–2 tidak boleh menjadi Admin Proyek.',
            ]);
        }

        $jobTitleLevel = isset($data['job_title_level']) ? (int) $data['job_title_level'] : null;

        if ($existingUser === null && ! User::jobLevelAllowsProjectMembership($jobTitleLevel)) {
            throw ValidationException::withMessages([
                'job_title_level' => 'Jabatan level 1–2 tidak boleh menjadi Admin Proyek.',
            ]);
        }

        if ($existingUser === null) {
            $created = $this->createAccount->execute($actor, [
                'nrp' => $nrp,
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'position_title' => $data['position_title'] ?? null,
                'job_title_level' => $jobTitleLevel,
            ]);
            $user = $created['user'];
            $temporaryPassword = $created['temporary_password'];
        } else {
            $user = $existingUser;
            $temporaryPassword = null;
        }

        DB::transaction(function () use ($actor, $project, $user, $data): void {
            $project->users()->syncWithoutDetaching([
                $user->id => [
                    'role' => ProjectRole::ProjectAdmin->value,
                    'position_title' => $data['position_title'] ?? null,
                    'added_by' => $actor->id,
                ],
            ]);

            ProjectMemberLog::record($project, $user, $actor, ProjectMemberAction::MemberAdded, [
                'role' => ProjectRole::ProjectAdmin->value,
            ]);

            // ASSUMPTION: "ganti" Admin Proyek = Admin Proyek lama yang tinggal satu diturunkan
            // menjadi Koordinator setelah pengganti ditunjuk, sehingga BP-03 tetap terpenuhi.
            $otherAdmins = $project->users()
                ->wherePivot('role', ProjectRole::ProjectAdmin->value)
                ->where('users.id', '!=', $user->id)
                ->get();

            if ($otherAdmins->count() === 1) {
                $previousAdmin = $otherAdmins->first();
                $project->users()->updateExistingPivot($previousAdmin->id, [
                    'role' => ProjectRole::Coordinator->value,
                ]);
                ProjectMemberLog::record($project, $previousAdmin, $actor, ProjectMemberAction::RoleChanged, [
                    'from' => ['role' => ProjectRole::ProjectAdmin->value],
                    'to' => ['role' => ProjectRole::Coordinator->value],
                ]);
            }
        });

        return ['user' => $user, 'temporary_password' => $temporaryPassword];
    }
}
