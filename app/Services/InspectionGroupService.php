<?php

namespace App\Services;

use App\Enums\NotificationEvent;
use App\Enums\ProjectRole;
use App\Models\Inspection;
use App\Models\InspectionGroup;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InspectionGroupService
{
    public function __construct(
        private readonly ActivityLogService $logs,
        private readonly NotificationResolver $notifications,
    ) {}

    public function ensureDefaultGroup(Project $project): InspectionGroup
    {
        return InspectionGroup::query()->firstOrCreate(
            [
                'project_id' => $project->id,
                'name' => 'Umum',
            ],
            [
                'description' => 'Kelompok default untuk seluruh personel proyek.',
                'is_default' => true,
                'is_active' => true,
            ],
        );
    }

    /** @param array<int, int> $userIds */
    public function syncMembers(InspectionGroup $group, array $userIds): void
    {
        $userIds = array_values(array_unique(array_map('intval', $userIds)));

        if ($userIds !== []) {
            $memberIds = $group->project->users()
                ->whereKey($userIds)
                ->pluck('users.id')
                ->map(fn (mixed $id): int => (int) $id)
                ->all();
            $missing = array_diff($userIds, $memberIds);

            if ($missing !== []) {
                throw ValidationException::withMessages([
                    'user_ids' => 'Semua anggota kelompok harus menjadi personel proyek yang sama.',
                ]);
            }
        }

        $group->users()->sync($userIds);
    }

    /** @return Collection<int, InspectionGroup> */
    public function groupsFor(User $user, Project $project): Collection
    {
        return $project->inspectionGroups()
            ->where('is_active', true)
            ->when(
                ! $user->hasProjectRole($project, ProjectRole::Coordinator),
                fn (Builder $query) => $query->whereHas(
                    'users',
                    fn (Builder $memberQuery) => $memberQuery->where('users.id', $user->id),
                ),
            )
            ->get();
    }

    public function defaultGroupFor(User $user, Project $project): ?InspectionGroup
    {
        $groups = $this->groupsFor($user, $project);

        if ($groups->isEmpty()) {
            if (! $project->users()->whereKey($user->id)->exists()) {
                return null;
            }

            $default = $this->ensureDefaultGroup($project);
            $default->users()->syncWithoutDetaching([$user->id]);

            return $default;
        }

        return $groups->firstWhere('is_default', true) ?? $groups->first();
    }

    public function canManage(User $user, Inspection $inspection): bool
    {
        $project = $inspection->project;

        if ($project === null || ! $project->users()->whereKey($user->id)->exists()) {
            return false;
        }

        if ($inspection->created_by === $user->id) {
            return true;
        }

        if ($user->hasProjectRole($project, ProjectRole::Coordinator)) {
            return true;
        }

        if ($inspection->group?->is_default === true) {
            return true;
        }

        return $inspection->group?->users()->whereKey($user->id)->exists() ?? false;
    }

    public function assertCanManage(User $user, Inspection $inspection): void
    {
        if (! $this->canManage($user, $inspection)) {
            throw ValidationException::withMessages([
                'inspection' => 'Anda tidak berhak mengelola SIR di kelompok ini.',
            ]);
        }
    }

    public function moveInspection(Inspection $inspection, InspectionGroup $group, User $actor): void
    {
        if ($group->project_id !== $inspection->project_id) {
            throw ValidationException::withMessages([
                'group_id' => 'Kelompok harus berada di proyek yang sama dengan SIR.',
            ]);
        }

        if (! $group->is_active) {
            throw ValidationException::withMessages([
                'group_id' => 'Kelompok nonaktif tidak dapat menerima SIR.',
            ]);
        }

        if ($inspection->group_id === $group->id) {
            return;
        }

        $oldGroup = $inspection->group;

        DB::transaction(function () use ($actor, $group, $inspection, $oldGroup): void {
            $inspection->update([
                'group_id' => $group->id,
                'updated_by' => $actor->id,
            ]);

            $this->logs->record(
                $inspection->project,
                $inspection,
                $actor,
                'inspection.group_moved',
                [
                    'group_id' => [
                        'from' => $oldGroup?->id,
                        'to' => $group->id,
                    ],
                    'group_name' => [
                        'from' => $oldGroup?->name,
                        'to' => $group->name,
                    ],
                ],
            );

            DB::afterCommit(fn () => $this->notifications->send(
                NotificationEvent::InspectionGroupMoved,
                $inspection,
                $actor,
                $group,
            ));
        });
    }
}
