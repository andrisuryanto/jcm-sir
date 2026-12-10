<?php

namespace App\Http\Controllers\Setup;

use App\Actions\CreateInspectionGroupAction;
use App\Actions\DeleteInspectionGroupAction;
use App\Actions\SyncInspectionGroupMembersAction;
use App\Actions\UpdateInspectionGroupAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInspectionGroupRequest;
use App\Http\Requests\SyncInspectionGroupMembersRequest;
use App\Http\Requests\UpdateInspectionGroupRequest;
use App\Models\InspectionGroup;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InspectionGroupController extends Controller
{
    public function store(
        StoreInspectionGroupRequest $request,
        Project $project,
        CreateInspectionGroupAction $action,
    ): RedirectResponse {
        Gate::authorize('manageConfiguration', $project);

        $action->execute($request->user(), $project, $request->validated());

        return back()->with('success', 'Kelompok pemeriksaan berhasil dibuat.');
    }

    public function update(
        UpdateInspectionGroupRequest $request,
        InspectionGroup $group,
        UpdateInspectionGroupAction $action,
    ): RedirectResponse {
        Gate::authorize('manageConfiguration', $group->project);

        $action->execute($request->user(), $group, $request->validated());

        return back()->with('success', 'Kelompok pemeriksaan berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        InspectionGroup $group,
        DeleteInspectionGroupAction $action,
    ): RedirectResponse {
        Gate::authorize('manageConfiguration', $group->project);

        $action->execute($request->user(), $group);

        return back()->with('success', 'Kelompok pemeriksaan berhasil dihapus.');
    }

    public function syncMembers(
        SyncInspectionGroupMembersRequest $request,
        InspectionGroup $group,
        SyncInspectionGroupMembersAction $action,
    ): RedirectResponse {
        Gate::authorize('manageConfiguration', $group->project);

        $action->execute(
            $request->user(),
            $group,
            (array) $request->validated('user_ids', []),
        );

        return back()->with('success', 'Anggota kelompok berhasil disimpan.');
    }
}
