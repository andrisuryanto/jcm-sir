<?php

namespace App\Actions;

use App\Enums\ProjectStatus;
use App\Models\Project;

class UpdateProjectStatusAction
{
    public function archive(Project $project): Project
    {
        return $this->change($project, ProjectStatus::Archived);
    }

    public function restore(Project $project): Project
    {
        return $this->change($project, ProjectStatus::Active);
    }

    private function change(Project $project, ProjectStatus $status): Project
    {
        $project->forceFill(['status' => $status])->save();

        return $project->refresh();
    }
}
