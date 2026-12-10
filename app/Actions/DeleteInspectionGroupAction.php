<?php

namespace App\Actions;

use App\Models\InspectionGroup;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteInspectionGroupAction
{
    public function __construct(private readonly ActivityLogService $logs) {}

    public function execute(User $actor, InspectionGroup $group): void
    {
        if ($group->is_default) {
            throw ValidationException::withMessages([
                'group' => 'Kelompok default tidak dapat dihapus.',
            ]);
        }

        if ($group->inspections()->exists()) {
            throw ValidationException::withMessages([
                'group' => 'Pindahkan semua SIR dari kelompok ini sebelum menghapusnya.',
            ]);
        }

        DB::transaction(function () use ($actor, $group): void {
            $changes = [
                'name' => ['from' => $group->name, 'to' => null],
                'description' => ['from' => $group->description, 'to' => null],
                'is_active' => ['from' => $group->is_active, 'to' => null],
            ];

            $this->logs->record($group->project, $group, $actor, 'group.deleted', $changes);
            $group->delete();
        });
    }
}
