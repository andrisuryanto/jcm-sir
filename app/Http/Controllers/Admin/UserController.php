<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ActivateUserAction;
use App\Actions\DeactivateUserAction;
use App\Actions\ResetPasswordAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\UpdateAccountRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\ActiveProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $projectId = $request->integer('project_id');
        $projectId = $projectId > 0 ? $projectId : null;

        $users = User::query()
            ->with(['projects' => fn ($query) => $query->select('projects.id', 'projects.name')])
            ->when($search !== '', fn ($query) => $query->where(
                fn ($inner) => $inner
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('nrp', 'like', "%{$search}%")
            ))
            ->when($projectId !== null, fn ($query) => $query
                ->whereHas('projects', fn ($inner) => $inner->whereKey($projectId)))
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $user) => [
                'id' => $user->id,
                'nrp' => $user->nrp,
                'name' => $user->name,
                'email' => $user->email,
                'job_title_level' => $user->job_title_level,
                'leadership_role' => $user->leadership_role?->value,
                'system_role' => $user->system_role->value,
                'is_active' => $user->is_active,
                'must_change_password' => $user->must_change_password,
                'last_login_at' => $user->last_login_at?->format('d M Y H:i'),
                'projects' => $user->projects->map(fn ($project) => [
                    'id' => $project->id,
                    'name' => $project->name,
                    'role' => $user->projectRoleFor($project)?->value,
                ])->all(),
            ]);

        return Inertia::render('admin/users/index', [
            'users' => $users,
            'projects' => Project::query()
                ->orderBy('name')
                ->get(['id', 'name']),
            'filters' => [
                'search' => $search,
                'project_id' => $projectId,
            ],
        ]);
    }

    public function update(UpdateAccountRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);
        $user->update($request->validated());

        return back()->with('success', 'Akun berhasil diperbarui.');
    }

    public function resetPassword(
        ResetPasswordRequest $request,
        ResetPasswordAction $action,
        ActiveProjectService $activeProjects,
    ): RedirectResponse {
        /** @var User $target */
        $target = User::query()->findOrFail((int) $request->validated('user_id'));
        Gate::authorize('resetPassword', $target);

        $actor = $request->user();
        $project = $actor->isSystemAdmin()
            ? null
            : $activeProjects->current($actor);

        $temporaryPassword = $action->execute($actor, $target, $project);
        $request->session()->flash('temporary_password', $temporaryPassword);
        $request->session()->flash('temporary_password_redirect', route('admin.users.index'));

        return redirect()->route('auth.temporary-password')
            ->with('success', 'Password sementara berhasil dibuat.');
    }

    public function deactivate(User $user, DeactivateUserAction $action): RedirectResponse
    {
        Gate::authorize('deactivate', $user);
        $action->execute(request()->user(), $user);

        return back()->with('success', 'Akun dinonaktifkan.');
    }

    public function activate(User $user, ActivateUserAction $action): RedirectResponse
    {
        Gate::authorize('activate', $user);
        $action->execute(request()->user(), $user);

        return back()->with('success', 'Akun diaktifkan kembali.');
    }

    private function toRow(User $user): array
    {
        return [
            'id' => $user->id,
            'nrp' => $user->nrp,
            'name' => $user->name,
            'email' => $user->email,
            'job_title_level' => $user->job_title_level,
            'leadership_role' => $user->leadership_role,
            'system_role' => $user->system_role,
            'is_active' => $user->is_active,
            'must_change_password' => $user->must_change_password,
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'projects' => $user->projects->map(fn (Project $project) => [
                'id' => $project->id,
                'name' => $project->name,
                'role' => $project->pivot->role,
            ])->all(),
        ];
    }

    public function show(User $user): Response
    {
        return Inertia::render('admin/users/show', [
            'account' => $this->toRow($user),
        ]);
    }
}
