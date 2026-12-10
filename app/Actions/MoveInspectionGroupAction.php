<?php

namespace App\Actions;

use App\Enums\ProjectRole;
use App\Models\Inspection;
use App\Models\InspectionGroup;
use App\Models\User;
use App\Services\InspectionGroupService;
use Illuminate\Validation\ValidationException;

class MoveInspectionGroupAction
{
    public function __construct(private readonly InspectionGroupService $groups) {}

    public function execute(User $actor, Inspection $inspection, InspectionGroup $group): Inspection
    {
        if (! $actor->hasProjectRole($inspection->project, ProjectRole::Coordinator)) {
            throw ValidationException::withMessages([
                'group_id' => 'Hanya koordinator yang dapat memindahkan kelompok SIR.',
            ]);
        }

        $this->groups->moveInspection($inspection, $group, $actor);

        return $inspection->fresh();
    }
}
