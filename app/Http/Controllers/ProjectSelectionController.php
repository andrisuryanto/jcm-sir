<?php

namespace App\Http\Controllers;

use App\Enums\ProjectRole;
use App\Http\Requests\SelectProjectRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\ActiveProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProjectSelectionController extends Controller
{
    public function index(): Response
    {
        /** @var User $user */
        $user = Auth::user();
        $projects = app(ActiveProjectService::class)->selectableProjects($user);

        return Inertia::render('projects/select', [
            'projects' => $projects->map(fn (Project $project) => [
                'id' => $project->id,
                'name' => $project->name,
                'code' => $project->code,
                'status' => $project->status->value,
                'role' => $user->projectRoleFor($project)?->value,
            ])->all(),
            'active_project_id' => app(ActiveProjectService::class)->current($user)?->id,
        ]);
    }

    public function store(SelectProjectRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $project = Project::query()->findOrFail((int) $request->validated('project_id'));

        abort_unless($user->projects()->whereKey($project->getKey())->exists(), 403);

        if (! $project->status->canCreateDocuments()
            && ! $user->hasProjectRole($project, ProjectRole::ProjectAdmin)) {
            return back()->with('error', 'Proyek belum aktif. Hubungi Admin Proyek.');
        }

        app(ActiveProjectService::class)->set($project, $user);

        if ($project->status->isSetup()
            && $user->hasProjectRole($project, ProjectRole::ProjectAdmin)) {
            return redirect()->route('setup.show', $project);
        }

        return redirect()->intended(route('home'));
    }
}
