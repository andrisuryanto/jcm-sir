<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    public function index(): Response
    {
        $statusCounts = Project::query()
            ->select('status')
            ->get()
            ->countBy(fn (Project $project) => $project->status->value);

        $recentProjects = Project::query()
            ->withCount('users')
            ->latest()
            ->take(6)
            ->get()
            ->map(fn (Project $project) => [
                'id' => $project->id,
                'code' => $project->code,
                'name' => $project->name,
                'status' => $project->status->value,
                'status_label' => $project->status->label(),
                'members' => $project->users_count,
                'admins' => (int) $project->users()
                    ->wherePivot('role', ProjectRole::ProjectAdmin->value)
                    ->count(),
            ])->all();

        return Inertia::render('admin/dashboard', [
            'stats' => [
                'projects' => Project::query()->count(),
                'setup' => (int) ($statusCounts[ProjectStatus::Setup->value] ?? 0),
                'active' => (int) ($statusCounts[ProjectStatus::Active->value] ?? 0),
                'archived' => (int) ($statusCounts[ProjectStatus::Archived->value] ?? 0),
                'users' => User::query()->count(),
                'active_users' => User::query()->where('is_active', true)->count(),
                'projects_without_admin' => Project::query()
                    ->whereDoesntHave('users', fn ($query) => $query
                        ->where('project_user.role', ProjectRole::ProjectAdmin->value))
                    ->count(),
            ],
            'projects' => $recentProjects,
        ]);
    }
}
