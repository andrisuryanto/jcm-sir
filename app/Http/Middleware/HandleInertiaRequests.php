<?php

namespace App\Http\Middleware;

use App\Enums\ProjectActivationRequestStatus;
use App\Enums\ProjectRole;
use App\Models\Inspection;
use App\Models\Memo;
use App\Models\Project;
use App\Models\ProjectActivationRequest;
use App\Models\User;
use App\Services\ActiveProjectService;
use App\Services\ApprovalService;
use App\Services\NotificationViewService;
use App\Services\PendingTemporaryPasswordService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /** @var string */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();
        $activeProjects = app(ActiveProjectService::class);
        $activeProject = $user === null ? null : $activeProjects->current($user);

        $projects = $user === null
            ? collect()
            : $user->projects()->withPivot(['role'])->get()->map(fn (Project $project) => [
                'id' => $project->id,
                'name' => $project->name,
                'code' => $project->code,
                'status' => $project->status->value,
                'role' => $user->projectRoleFor($project)?->value,
            ])->all();

        $inspectionGroups = $user !== null && $activeProject !== null
            ? $activeProject->inspectionGroups()
                ->where('is_active', true)
                ->whereHas('users', fn ($query) => $query->where('users.id', $user->id))
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn ($group) => ['id' => $group->id, 'name' => $group->name])
                ->values()
                ->all()
            : [];

        $pendingApprovalsCount = $user !== null
            && $activeProject !== null
            && $user->projectRoleFor($activeProject) === ProjectRole::ProjectHead
                ? app(ApprovalService::class)->pendingCount($activeProject, $user)
                : 0;

        $pendingProjectActivationRequestsCount = $user !== null && $user->isSystemAdmin()
            ? ProjectActivationRequest::query()
                ->where('status', ProjectActivationRequestStatus::Pending->value)
                ->count()
            : 0;

        $notificationView = app(NotificationViewService::class);
        $can = [
            'create_inspection' => $user !== null
                && Gate::forUser($user)->allows('create', Inspection::class),
            'create_memo' => $user !== null
                && Gate::forUser($user)->allows('create', Memo::class),
            'switch_project' => $user !== null
                && $activeProjects->selectableProjects($user)->count() > 1,
        ];

        return [
            ...parent::share($request),
            'can' => $can,
            'pending_approvals_count' => $pendingApprovalsCount,
            'pending_project_activation_requests_count' => $pendingProjectActivationRequestsCount,
            'notifications' => fn () => $user === null
                ? ['unread_count' => 0, 'recent' => []]
                : [
                    'unread_count' => $notificationView->unreadCount($user),
                    'recent' => $notificationView->recent($user),
                ],
            'pending_temporary_passwords' => fn () => $this->pendingTemporaryPasswords($request),
            'auth' => [
                'user' => $user === null ? null : [
                    'id' => $user->id,
                    'nrp' => $user->nrp,
                    'name' => $user->name,
                    'email' => $user->email,
                    'position' => $user->position_title,
                    'job_title_level' => $user->job_title_level,
                    'system_role' => $user->system_role->value,
                    'project_role' => $activeProject === null
                        ? null
                        : $user->projectRoleFor($activeProject)?->value,
                    'must_change_password' => $user->must_change_password,
                    'is_active' => $user->is_active,
                    'project' => $activeProject === null ? null : [
                        'id' => $activeProject->id,
                        'name' => $activeProject->name,
                        'code' => $activeProject->code,
                        'status' => $activeProject->status->value,
                    ],
                    'projects' => $projects,
                    'inspection_groups' => $inspectionGroups,
                ],
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'member_confirmation' => $request->session()->get('member_confirmation'),
                'temporary_password' => $request->session()->get('temporary_password'),
            ],
        ];
    }

    private function pendingTemporaryPasswords(Request $request): array
    {
        if (! $request->routeIs('setup.*', 'projects.setup.*')) {
            return [];
        }

        $project = $request->route('project');
        $projectId = $project instanceof Project
            ? $project->getKey()
            : (is_numeric($project) ? (int) $project : null);

        if ($projectId === null) {
            return [];
        }

        return app(PendingTemporaryPasswordService::class)->all($projectId);
    }
}
