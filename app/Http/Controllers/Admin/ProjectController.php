<?php

namespace App\Http\Controllers\Admin;

use App\Actions\AssignProjectAdminAction;
use App\Actions\UpdateProjectStatusAction;
use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\AssignProjectAdminRequest;
use App\Http\Requests\StoreProjectRequest;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $projects = Project::query()
            ->withCount('users')
            ->when($search !== '', fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%"))
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Project $project) => [
                'id' => $project->id,
                'code' => $project->code,
                'name' => $project->name,
                'status' => $project->status->value,
                'members' => $project->users_count,
                'admins' => (int) $project->users()
                    ->wherePivot('role', 'project_admin')->count(),
                'created_at' => $project->created_at?->format('d M Y'),
            ]);

        return Inertia::render('admin/projects/index', [
            'projects' => $projects,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $settings = [
            'report_title' => $data['settings']['report_title'] ?? null,
            'logo' => null,
        ];

        if ($request->hasFile('settings.logo')) {
            $settings['logo'] = $request->file('settings.logo')
                ->store('project-logos/'.$data['code'], 'local');
        }

        $project = Project::create([
            'code' => $data['code'],
            'name' => $data['name'],
            'status' => ProjectStatus::Setup,
            'number_format' => $data['number_format'],
            'memo_number_format' => $data['memo_number_format'],
            'settings' => $settings,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.projects.show', $project)
            ->with('success', 'Proyek berhasil dibuat. Silakan tunjuk Admin Proyek di halaman detail.');
    }

    public function show(Project $project): Response
    {
        return Inertia::render('admin/projects/show', [
            'project' => [
                'id' => $project->id,
                'code' => $project->code,
                'name' => $project->name,
                'status' => $project->status->value,
                'number_format' => $project->number_format,
                'memo_number_format' => $project->memo_number_format,
                'settings' => $project->settings,
                'created_by' => $project->creator?->name,
                'members' => $project->users()
                    ->get([
                        'users.id',
                        'users.nrp',
                        'users.name',
                        'users.email',
                        'users.job_title_level',
                    ])
                    ->sortBy(fn ($user) => [
                        $user->pivot->role?->isProjectAdmin() ? 0 : 1,
                        $user->name,
                    ])
                    ->values()
                    ->map(fn ($user) => [
                        'id' => $user->id,
                        'nrp' => $user->nrp,
                        'name' => $user->name,
                        'email' => $user->email,
                        'job_title_level' => $user->job_title_level,
                        'role' => $user->pivot->role?->value ?? null,
                        'role_label' => $user->pivot->role?->label() ?? '-',
                        'position_title' => $user->pivot->position_title,
                    ])->all(),
            ],
        ]);
    }

    public function assignAdmin(
        AssignProjectAdminRequest $request,
        Project $project,
        AssignProjectAdminAction $action,
    ): RedirectResponse {
        if (! $project->status->isSetup()) {
            throw ValidationException::withMessages([
                'project' => 'Admin Proyek hanya dapat ditunjuk saat proyek masih berstatus setup.',
            ]);
        }

        $result = $action->execute($request->user(), $project, $request->validated());

        if ($result['temporary_password'] !== null) {
            $request->session()->flash('temporary_password', $result['temporary_password']);
            $request->session()->flash('temporary_password_redirect', route('admin.projects.show', $project));

            return redirect()->route('auth.temporary-password')
                ->with('success', 'Admin Proyek berhasil ditunjuk. Password sementara ditampilkan pada halaman berikutnya.');
        }

        return back()->with('success', 'Admin Proyek berhasil ditunjuk. Akun yang sudah ada tetap memakai password saat ini.');
    }

    public function archive(Project $project, UpdateProjectStatusAction $action): RedirectResponse
    {
        Gate::authorize('archive', $project);
        $action->archive($project);

        return back()->with('success', 'Proyek diarsipkan.');
    }

    public function restore(Project $project, UpdateProjectStatusAction $action): RedirectResponse
    {
        Gate::authorize('restore', $project);
        $action->restore($project);

        return back()->with('success', 'Proyek diaktifkan kembali.');
    }
}
