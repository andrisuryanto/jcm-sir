<?php

namespace App\Http\Controllers\Auth;

use App\Enums\ProjectRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Services\ActiveProjectService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ChangePasswordController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('auth/change-password');
    }

    public function store(
        ChangePasswordRequest $request,
        ActiveProjectService $activeProjects,
    ): RedirectResponse {
        $user = $request->user();
        $user->forceFill([
            'password' => $request->validated('password'),
            'must_change_password' => false,
        ])->save();

        $request->session()->regenerate();

        $message = 'Password berhasil diganti.';

        if ($user->isSystemAdmin()) {
            return redirect()->route('admin.dashboard')->with('success', $message);
        }

        $activeProject = $activeProjects->current($user);

        if ($activeProject?->status->isSetup()
            && $user->hasProjectRole($activeProject, ProjectRole::ProjectAdmin)) {
            return redirect()->route('setup.show', ['project' => $activeProject])
                ->with('success', $message);
        }

        return redirect()->route('home')->with('success', $message);
    }
}
