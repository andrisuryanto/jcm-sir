<?php

namespace App\Actions;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Services\ProjectSetupService;
use Illuminate\Validation\ValidationException;

class ActivateProjectAction
{
    public function __construct(private readonly ProjectSetupService $setup) {}

    public function execute(Project $project): Project
    {
        if (! $this->setup->isComplete($project)) {
            throw ValidationException::withMessages([
                'activation' => 'Checklist aktivasi belum terpenuhi.',
            ]);
        }

        $project->forceFill([
            'status' => ProjectStatus::Active,
            'activated_at' => now(),
        ])->save();

        return $project->refresh();
    }
}
