<?php

namespace App\Http\Middleware;

use App\Enums\ProjectRole;
use App\Models\User;
use App\Services\ActiveProjectService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProjectSelected
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null || $request->routeIs([
            'projects.select',
            'projects.select.store',
            'password.*',
            'profile.*',
            'notifications.*',
            'logout',
            'admin.*',
        ])) {
            return $next($request);
        }

        if ($user->isSystemAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $activeProject = app(ActiveProjectService::class)->current($user);

        if ($activeProject === null) {
            return redirect()->route('projects.select');
        }

        $isProjectAdmin = $user->hasProjectRole($activeProject, ProjectRole::ProjectAdmin);
        $isOperationalRoute = ! $request->routeIs('setup.*');

        if ($isOperationalRoute && ! $activeProject->status->canCreateDocuments()) {
            return redirect()->route('projects.select')
                ->with('error', 'Proyek belum aktif. Selesaikan wizard setup terlebih dahulu.');
        }

        if ($isOperationalRoute && ! $isProjectAdmin && $activeProject->status->isSetup()) {
            return redirect()->route('projects.select')
                ->with('error', 'Proyek belum aktif. Hubungi Admin Proyek.');
        }

        if ($isOperationalRoute && ! $isProjectAdmin && $activeProject->status->isArchived()) {
            return redirect()->route('projects.select')
                ->with('error', 'Proyek ini sudah diarsipkan.');
        }

        return $next($request);
    }
}
