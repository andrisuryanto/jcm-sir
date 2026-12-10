<?php

namespace App\Services;

use App\Enums\ProjectRole;
use App\Models\ApprovalSetting;
use App\Models\InspectionCategory;
use App\Models\MemoAspect;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkArea;
use App\Models\WorkPackage;
use Illuminate\Support\Collection;

class ProjectSetupService
{
    /**
     * @return array<int, array{key: string, label: string, passed: bool, detail: string}>
     */
    public function checklist(Project $project): array
    {
        $adminCount = (int) $project->users()
            ->wherePivot('role', 'project_admin')->count();
        $inspectionCreatorRoles = array_map(
            fn (ProjectRole $role): string => $role->value,
            array_filter(
                ProjectRole::cases(),
                fn (ProjectRole $role): bool => $role->canCreateDocument(),
            ),
        );
        $inspectionCreatorCount = (int) $project->users()
            ->wherePivotIn('role', $inspectionCreatorRoles)->count();
        $categoryCount = (int) $project->categories()->where('is_active', true)->count();
        // ASSUMPTION: aspek memo diwajibkan karena wizard Phase 3 menyiapkan konfigurasi memo.
        $aspectCount = (int) $project->aspects()->where('is_active', true)->count();

        $items = [
            [
                'key' => 'project_admin',
                'label' => 'Minimal satu Admin Proyek',
                'passed' => $adminCount >= 1,
                'detail' => "{$adminCount} Admin Proyek terdaftar",
            ],
            [
                'key' => 'inspection_creator',
                'label' => 'Minimal satu pembuat SIR/memo',
                'passed' => $inspectionCreatorCount >= 1,
                'detail' => "{$inspectionCreatorCount} pembuat SIR/memo terdaftar",
            ],
            [
                'key' => 'categories',
                'label' => 'Minimal satu kategori SIR aktif',
                'passed' => $categoryCount >= 1,
                'detail' => "{$categoryCount} kategori aktif",
            ],
            [
                'key' => 'aspects',
                'label' => 'Minimal satu aspek memo aktif',
                'passed' => $aspectCount >= 1,
                'detail' => "{$aspectCount} aspek aktif",
            ],
            [
                'key' => 'number_format',
                'label' => 'Format nomor SIR dan memo valid',
                'passed' => $this->isValidPattern($project->number_format)
                    && $this->isValidPattern($project->memo_number_format),
                'detail' => 'Token {seq} dan {year} wajib ada',
            ],
        ];

        if (ApprovalSetting::isMemoRequired($project)) {
            $approverCount = $this->eligibleApprovers($project)->count();
            $items[] = [
                'key' => 'memo_approver',
                'label' => 'Minimal satu project_head memenuhi syarat',
                'passed' => $approverCount >= 1,
                'detail' => "{$approverCount} approver memo memenuhi syarat",
            ];
        }

        return $items;
    }

    /** @return Collection<int, User> */
    public function eligibleApprovers(Project $project): Collection
    {
        return $project->users()
            ->wherePivot('role', ProjectRole::ProjectHead->value)
            ->get()
            ->filter(fn (User $user): bool => $user->canBeProjectHead())
            ->values();
    }

    public function approvalReady(Project $project): bool
    {
        return ! ApprovalSetting::isMemoRequired($project)
            || $this->eligibleApprovers($project)->isNotEmpty();
    }

    public function isComplete(Project $project): bool
    {
        return collect($this->checklist($project))->every(fn (array $item) => $item['passed']);
    }

    public function stepRules(Project $project): array
    {
        $checklist = collect($this->checklist($project))->keyBy('key');
        $passed = fn (string $key): bool => (bool) ($checklist[$key]['passed'] ?? false);

        $creatorRoles = array_map(
            fn (ProjectRole $role): string => $role->value,
            array_filter(
                ProjectRole::cases(),
                fn (ProjectRole $role): bool => $role->canCreateDocument(),
            ),
        );
        $personnelCount = (int) $project->users()
            ->wherePivotIn('role', array_merge([ProjectRole::ProjectAdmin->value], $creatorRoles))
            ->count();
        $personnelReady = $passed('project_admin')
            && $passed('inspection_creator')
            && $personnelCount >= 2;
        $categoriesReady = $passed('categories') && $passed('aspects');

        return [
            1 => [
                'canSkip' => false,
                'canContinue' => $personnelReady,
                'reason' => $personnelReady
                    ? ''
                    : 'Minimal 2 personel: 1 Admin Proyek dan 1 pembuat SIR/memo.',
            ],
            2 => [
                'canSkip' => false,
                'canContinue' => $categoriesReady,
                'reason' => $categoriesReady
                    ? ''
                    : 'Minimal 1 kategori SIR dan 1 aspek memo aktif wajib diisi.',
            ],
            3 => [
                'canSkip' => true,
                'canContinue' => true,
                'reason' => 'Format default sudah tersedia dan dapat diubah kapan saja.',
            ],
            4 => [
                'canSkip' => false,
                'canContinue' => false,
                'reason' => 'Aktivasi tersedia setelah seluruh checklist terpenuhi.',
            ],
        ];
    }

    /** @param array<int, array<string, mixed>> $rows */
    public function syncCategories(Project $project, array $rows): void
    {
        foreach ($rows as $row) {
            $key = isset($row['id'])
                ? ['project_id' => $project->id, 'id' => $row['id']]
                : ['project_id' => $project->id, 'name' => $row['name']];

            InspectionCategory::query()->updateOrCreate($key, [
                'name' => $row['name'],
                'sort_order' => (int) ($row['sort_order'] ?? 0),
                'is_active' => (bool) ($row['is_active'] ?? true),
            ]);
        }
    }

    /** @param array<int, array<string, mixed>> $rows */
    public function syncAspects(Project $project, array $rows): void
    {
        foreach ($rows as $row) {
            $key = isset($row['id'])
                ? ['project_id' => $project->id, 'id' => $row['id']]
                : ['project_id' => $project->id, 'name' => $row['name']];

            MemoAspect::query()->updateOrCreate($key, [
                'name' => $row['name'],
                'sort_order' => (int) ($row['sort_order'] ?? 0),
                'is_active' => (bool) ($row['is_active'] ?? true),
            ]);
        }
    }

    public function syncWorkPackages(Project $project, array $rows): void
    {
        foreach ($rows as $row) {
            $key = isset($row['id'])
                ? ['project_id' => $project->id, 'id' => $row['id']]
                : ['project_id' => $project->id, 'name' => $row['name']];

            WorkPackage::query()->updateOrCreate($key, [
                'name' => $row['name'],
                'contractor' => $this->nullableString($row['contractor'] ?? null),
                'attention_to' => $this->nullableString($row['attention_to'] ?? null),
                'sort_order' => (int) ($row['sort_order'] ?? 0),
                'is_active' => (bool) ($row['is_active'] ?? true),
            ]);
        }
    }

    public function syncWorkAreas(Project $project, array $rows): void
    {
        foreach ($rows as $row) {
            $key = isset($row['id'])
                ? ['project_id' => $project->id, 'id' => $row['id']]
                : ['project_id' => $project->id, 'name' => $row['name']];

            WorkArea::query()->updateOrCreate($key, [
                'name' => $row['name'],
                'sort_order' => (int) ($row['sort_order'] ?? 0),
                'is_active' => (bool) ($row['is_active'] ?? true),
            ]);
        }
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return trim($value);
    }

    private function isValidPattern(?string $pattern): bool
    {
        if ($pattern === null || $pattern === '') {
            return false;
        }

        return str_contains($pattern, '{seq}') && str_contains($pattern, '{year}');
    }
}
