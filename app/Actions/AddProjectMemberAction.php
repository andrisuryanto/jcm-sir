<?php

namespace App\Actions;

use App\Enums\ProjectMemberAction;
use App\Enums\ProjectRole;
use App\Exceptions\MemberConfirmationRequired;
use App\Models\Project;
use App\Models\ProjectMemberLog;
use App\Models\User;
use App\Services\InspectionGroupService;
use Illuminate\Validation\ValidationException;

class AddProjectMemberAction
{
    public function __construct(
        private readonly CreateAccountAction $createAccount,
        private readonly InspectionGroupService $groups,
    ) {}

    /**
     * Tiga cabang: NRP sudah ada, NRP baru, akun nonaktif.
     *
     * @param  array<string, mixed>  $data
     * @return array{user: User, temporary_password: string|null}
     */
    public function execute(User $actor, Project $project, array $data): array
    {
        $nrp = User::normalizeNrp((string) $data['nrp']);
        $positionTitle = $data['position_title'] ?? null;
        $existingUser = User::query()->where('nrp', $nrp)->first();

        if ($existingUser !== null) {
            if (! $existingUser->is_active) {
                throw ValidationException::withMessages([
                    'nrp' => 'Akun dengan NRP ini nonaktif. Hubungi admin sistem.',
                ]);
            }

            if (! $existingUser->canBeProjectMember()) {
                throw ValidationException::withMessages([
                    'nrp' => 'Jabatan level 1–2 tidak boleh menjadi personel proyek.',
                ]);
            }

            $role = $this->resolveRole($data, $existingUser);
            $positionTitle = $positionTitle ?: $existingUser->position_title;

            $otherProjects = $existingUser->projects()
                ->where('projects.id', '!=', $project->id)
                ->get(['projects.id', 'projects.name']);

            $confirmation = [
                'mode' => 'existing',
                'nrp' => $existingUser->nrp,
                'name' => $existingUser->name,
                'role' => $role->value,
                'position_title' => $positionTitle,
                'job_title_level' => $existingUser->job_title_level,
                'leadership_role' => $existingUser->leadership_role?->value,
                'other_projects' => $otherProjects->map(fn (Project $item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                ])->all(),
            ];

            if (! (bool) ($data['confirm_existing'] ?? false)) {
                throw new MemberConfirmationRequired($confirmation);
            }

            if ($otherProjects->isNotEmpty() && ! (bool) ($data['confirm_other_project'] ?? false)) {
                throw new MemberConfirmationRequired($confirmation);
            }

            $this->attach($project, $existingUser, $actor, $role, $positionTitle);

            return ['user' => $existingUser, 'temporary_password' => null];
        }

        $jobTitleLevel = isset($data['job_title_level']) ? (int) $data['job_title_level'] : null;

        if (! User::jobLevelAllowsProjectMembership($jobTitleLevel)) {
            throw ValidationException::withMessages([
                'job_title_level' => 'Jabatan level 1–2 tidak boleh menjadi personel proyek.',
            ]);
        }

        $leadershipRole = $data['leadership_role'] ?? null;
        $candidate = new User([
            'job_title_level' => $jobTitleLevel,
            'leadership_role' => $leadershipRole,
        ]);
        $role = $this->resolveRole($data, $candidate);

        $created = $this->createAccount->execute($actor, [
            'nrp' => $nrp,
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'position_title' => $positionTitle,
            'job_title_level' => $jobTitleLevel,
            'leadership_role' => $leadershipRole,
        ]);

        $this->attach($project, $created['user'], $actor, $role, $positionTitle);

        return [
            'user' => $created['user'],
            'temporary_password' => $created['temporary_password'],
        ];
    }

    /** @param array<string, mixed> $data */
    private function resolveRole(array $data, User $user): ProjectRole
    {
        $requested = isset($data['role'])
            ? ProjectRole::tryFrom((string) $data['role'])
            : null;

        if (isset($data['role']) && $requested === null) {
            throw ValidationException::withMessages([
                'role' => 'Peran proyek tidak dikenal.',
            ]);
        }

        if ($requested === ProjectRole::ProjectHead && ! $user->canBeProjectHead()) {
            throw ValidationException::withMessages([
                'role' => 'Project head harus level 3 dengan leadership_role project_head atau project_deputy.',
            ]);
        }

        return $requested === ProjectRole::ProjectHead
            ? $requested
            : ProjectRole::forJobTitleLevel($user->job_title_level);
    }

    private function attach(
        Project $project,
        User $user,
        User $actor,
        ProjectRole $role,
        ?string $positionTitle,
    ): void {
        $project->users()->syncWithoutDetaching([
            $user->id => [
                'role' => $role->value,
                'position_title' => $positionTitle,
                'added_by' => $actor->id,
            ],
        ]);

        ProjectMemberLog::record($project, $user, $actor, ProjectMemberAction::MemberAdded, [
            'role' => $role->value,
            'position_title' => $positionTitle,
        ]);

        if ($role !== ProjectRole::Inspector) {
            return;
        }

        $activeGroups = $project->inspectionGroups()->where('is_active', true)->get();

        if ($activeGroups->count() !== 1 || ! $activeGroups->first()->is_default) {
            return;
        }

        $defaultGroup = $activeGroups->first();
        $memberIds = $defaultGroup->users()->pluck('users.id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
        $memberIds[] = $user->id;

        $this->groups->syncMembers($defaultGroup, $memberIds);
    }
}
