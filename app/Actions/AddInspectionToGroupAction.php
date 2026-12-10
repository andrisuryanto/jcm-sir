<?php

namespace App\Actions;

use App\Models\Inspection;
use App\Models\InspectionGroup;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\InspectionGroupService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddInspectionToGroupAction
{
    public function __construct(
        private readonly ActivityLogService $logs,
        private readonly InspectionGroupService $groups,
    ) {}

    public function execute(User $actor, Inspection $inspection, ?InspectionGroup $group = null): Inspection
    {
        $group ??= $this->groups->defaultGroupFor($actor, $inspection->project);

        if ($group === null) {
            throw ValidationException::withMessages([
                'group_id' => 'Pengguna belum memiliki kelompok aktif di proyek ini.',
            ]);
        }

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
            return $inspection;
        }

        DB::transaction(function () use ($actor, $group, $inspection): void {
            $oldGroup = $inspection->group;

            $inspection->update([
                'group_id' => $group->id,
                'updated_by' => $actor->id,
            ]);

            $this->logs->record($inspection->project, $inspection, $actor, 'inspection.group_assigned', [
                'group_id' => ['from' => $oldGroup?->id, 'to' => $group->id],
                'group_name' => ['from' => $oldGroup?->name, 'to' => $group->name],
            ]);
        });

        return $inspection;
    }
}
