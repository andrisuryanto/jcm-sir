<?php

namespace App\Actions;

use App\Models\MemoAspect;
use App\Models\Project;
use App\Services\ProjectSetupService;

class CreateMemoAspectAction
{
    public function __construct(private readonly ProjectSetupService $setup) {}

    public function execute(Project $project, string $name): MemoAspect
    {
        $sortOrder = (int) $project->aspects()->max('sort_order') + 1;

        $this->setup->syncAspects($project, [[
            'name' => $name,
            'sort_order' => $sortOrder,
            'is_active' => true,
        ]]);

        return $project->aspects()->where('name', $name)->firstOrFail();
    }
}
