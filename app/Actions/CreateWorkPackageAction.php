<?php

namespace App\Actions;

use App\Models\Project;
use App\Models\WorkPackage;
use App\Services\ProjectSetupService;

class CreateWorkPackageAction
{
    public function __construct(private readonly ProjectSetupService $setup) {}

    public function execute(Project $project, string $name): WorkPackage
    {
        $sortOrder = (int) $project->workPackages()->max('sort_order') + 1;

        $this->setup->syncWorkPackages($project, [
            ['name' => $name, 'sort_order' => $sortOrder],
        ]);

        return $project->workPackages()->where('name', $name)->firstOrFail();
    }
}
