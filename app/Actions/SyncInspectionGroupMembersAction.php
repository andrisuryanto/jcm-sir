<?php

namespace App\Actions;

use App\Models\InspectionGroup;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\InspectionGroupService;
use Illuminate\Support\Facades\DB;

class SyncInspectionGroupMembersAction
{
    public function __construct(
        private readonly ActivityLogService $logs,
        private readonly InspectionGroupService $groups,
    ) {}

    /** @param array<int, int> $userIds */
    public function execute(User $actor, InspectionGroup $group, array $userIds): void
    {
        $oldIds = $group->users()->pluck('users.id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
        $newIds = array_values(array_unique(array_map('intval', $userIds)));

        if ($oldIds === $newIds) {
            return;
        }

        DB::transaction(function () use ($actor, $group, $newIds, $oldIds): void {
            $this->groups->syncMembers($group, $newIds);

            $names = User::query()->whereKey($newIds)->pluck('name', 'id');
            $newMembers = array_map(
                fn (int $id): string => (string) ($names[$id] ?? $id),
                $newIds,
            );

            $this->logs->record($group->project, $group, $actor, 'group.members_synced', [
                'user_ids' => ['from' => $oldIds, 'to' => $newIds],
                'members' => ['from' => $oldIds, 'to' => $newMembers],
            ]);
        });
    }
}
