<?php

namespace App\Http\Controllers;

use App\Actions\CloseInspectionAction;
use App\Actions\MoveInspectionGroupAction;
use App\Actions\ReopenInspectionAction;
use App\Http\Requests\CloseInspectionRequest;
use App\Http\Requests\MoveInspectionGroupRequest;
use App\Http\Requests\ReopenInspectionRequest;
use App\Models\Inspection;
use App\Models\InspectionGroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class InspectionGroupController extends Controller
{
    public function moveGroup(
        MoveInspectionGroupRequest $request,
        Inspection $inspection,
        MoveInspectionGroupAction $action,
    ): RedirectResponse {
        Gate::authorize('moveGroup', $inspection);

        $group = InspectionGroup::query()->findOrFail($request->validated('group_id'));

        $action->execute($request->user(), $inspection, $group);

        return redirect()->route('findings.show', $inspection)
            ->with('success', 'Kelompok SIR berhasil dipindahkan.');
    }

    public function close(
        CloseInspectionRequest $request,
        Inspection $inspection,
        CloseInspectionAction $action,
    ): RedirectResponse {
        Gate::authorize('close', $inspection);

        $closingNote = $request->validated('closing_note');
        $action->execute(
            $request->user(),
            $inspection,
            is_string($closingNote) ? $closingNote : null,
        );

        return redirect()->route('findings.show', $inspection)
            ->with('success', 'SIR berhasil ditutup.');
    }

    public function reopen(
        ReopenInspectionRequest $request,
        Inspection $inspection,
        ReopenInspectionAction $action,
    ): RedirectResponse {
        Gate::authorize('reopen', $inspection);

        $action->execute($request->user(), $inspection, (string) $request->validated('reason'));

        return redirect()->route('findings.show', $inspection)
            ->with('success', 'SIR berhasil dibuka kembali.');
    }
}
