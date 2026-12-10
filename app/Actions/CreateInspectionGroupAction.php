<?php

namespace App\Actions;

use App\Models\InspectionGroup;
use App\Models\Project;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateInspectionGroupAction
{
    public function __construct(private readonly ActivityLogService $logs) {}

    /** @param array<string, mixed> $data */
    public function execute(User $actor, Project $project, array $data): InspectionGroup
    {
        $name = trim((string) ($data['name'] ?? ''));

        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => 'Nama kelompok wajib diisi.',
            ]);
        }

        if (InspectionGroup::query()->where('project_id', $project->id)->where('name', $name)->exists()) {
            throw ValidationException::withMessages([
                'name' => 'Nama kelompok sudah digunakan di proyek ini.',
            ]);
        }

        return DB::transaction(function () use ($actor, $data, $name, $project): InspectionGroup {
            $group = InspectionGroup::create([
                'project_id' => $project->id,
                'name' => $name,
                'description' => blank($data['description'] ?? null) ? null : trim((string) $data['description']),
                'is_default' => false,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $this->logs->record($project, $group, $actor, 'group.created', [
                'name' => ['from' => null, 'to' => $group->name],
                'is_active' => ['from' => null, 'to' => $group->is_active],
            ]);

            return $group;
        });
    }
}
