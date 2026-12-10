<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;
use App\Services\ActiveProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $project = app(ActiveProjectService::class)->current($user);

        $groups = $project === null
            ? []
            : $project->inspectionGroups()
                ->where('is_active', true)
                ->whereHas('users', fn ($query) => $query->where('users.id', $user->id))
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn ($group): array => ['id' => $group->id, 'name' => $group->name])
                ->values()
                ->all();

        return Inertia::render('profile/edit', [
            'active_project_groups' => $groups,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return back()->with('success', 'Profil berhasil disimpan.');
    }
}
