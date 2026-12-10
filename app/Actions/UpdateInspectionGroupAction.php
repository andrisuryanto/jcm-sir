<?php

namespace App\Actions;

use App\Models\InspectionGroup;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateInspectionGroupAction
{
    public function __construct(private readonly ActivityLogService $logs) {}

    /** @param array<string, mixed> $data */
    public function execute(User $actor, InspectionGroup $group, array $data): InspectionGroup
    {
        $name = trim((string) ($data['name'] ?? $group->name));
        $isActive = (bool) ($data['is_active'] ?? $group->is_active);

        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => 'Nama kelompok wajib diisi.',
            ]);
        }

        if ($group->is_default && ($name !== 'Umum' || ! $isActive)) {
            throw ValidationException::withMessages([
                'name' => 'Kelompok default tidak dapat diubah namanya atau dinonaktifkan.',
            ]);
        }

        if (InspectionGroup::query()
            ->where('project_id', $group->project_id)
            ->where('name', $name)
            ->whereKeyNot($group->getKey())
            ->exists()) {
            throw ValidationException::withMessages([
                'name' => 'Nama kelompok sudah digunakan di proyek ini.',
            ]);
        }

        return DB::transaction(function () use ($actor, $data, $group, $isActive, $name): InspectionGroup {
            $changes = [];
            $newDescription = array_key_exists('description', $data)
                ? (blank($data['description']) ? null : trim((string) $data['description']))
                : $group->description;

            if ($group->name !== $name) {
                $changes['name'] = ['from' => $group->name, 'to' => $name];
            }

            if ($group->description !== $newDescription) {
                $changes['description'] = ['from' => $group->description, 'to' => $newDescription];
            }

            if ($group->is_active !== $isActive) {
                $changes['is_active'] = ['from' => $group->is_active, 'to' => $isActive];
            }

            $group->update([
                'name' => $name,
                'description' => $newDescription,
                'is_active' => $isActive,
            ]);

            if ($changes !== []) {
                $this->logs->record($group->project, $group, $actor, 'group.updated', $changes);
            }

            return $group;
        });
    }
}
