<?php

namespace App\Actions;

use App\Models\Project;
use App\Models\WorkArea;
use App\Services\ProjectSetupService;

class CreateWorkAreaAction
{
    public function __construct(private readonly ProjectSetupService $setup) {}

    public function execute(Project $project, string $name): WorkArea
    {
        $sortOrder = (int) $project->workAreas()->max('sort_order') + 1;

        $this->setup->syncWorkAreas($project, [
            ['name' => $name, 'sort_order' => $sortOrder],
        ]);

        return $project->workAreas()->where('name', $name)->firstOrFail();
    }
}
