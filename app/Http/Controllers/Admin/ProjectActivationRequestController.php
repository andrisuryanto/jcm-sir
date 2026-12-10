<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProjectActivationRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\ProjectActivationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProjectActivationRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $statusParam = (string) $request->query('status', 'all');
        $status = ProjectActivationRequestStatus::tryFrom($statusParam);
        $statusFilter = $status === null ? 'all' : $status->value;

        $requests = ProjectActivationRequest::query()
            ->with(['processedBy:id,name'])
            ->when($status !== null, fn ($query) => $query->where('status', $status->value))
            ->when($search !== '', fn ($query) => $query->where(
                fn ($inner) => $inner
                    ->where('project_code', 'like', "%{$search}%")
                    ->orWhere('requester_nrp', 'like', "%{$search}%")
                    ->orWhere('requester_name', 'like', "%{$search}%")
            ))
            ->orderByRaw(
                'CASE WHEN status = ? THEN 0 ELSE 1 END',
                [ProjectActivationRequestStatus::Pending->value]
            )
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (ProjectActivationRequest $activationRequest): array => [
                'id' => $activationRequest->id,
                'project_code' => $activationRequest->project_code,
                'requester_nrp' => $activationRequest->requester_nrp,
                'requester_name' => $activationRequest->requester_name,
                'status' => $activationRequest->status->value,
                'status_label' => $activationRequest->status->label(),
                'created_at' => $activationRequest->created_at?->format('d M Y H:i'),
                'processed_at' => $activationRequest->processed_at?->format('d M Y H:i'),
                'processed_by' => $activationRequest->processedBy?->name,
            ]);

        return Inertia::render('admin/project-activation-requests/index', [
            'requests' => $requests,
            'filters' => [
                'search' => $search,
                'status' => $statusFilter,
            ],
        ]);
    }

    public function markProcessed(
        Request $request,
        ProjectActivationRequest $projectActivationRequest,
    ): RedirectResponse {
        $projectActivationRequest->update([
            'status' => ProjectActivationRequestStatus::Processed,
            'processed_at' => now(),
            'processed_by' => $request->user()?->getKey(),
        ]);

        return back()->with('success', 'Pengajuan ditandai sudah diproses.');
    }

    public function markPending(
        ProjectActivationRequest $projectActivationRequest,
    ): RedirectResponse {
        $projectActivationRequest->update([
            'status' => ProjectActivationRequestStatus::Pending,
            'processed_at' => null,
            'processed_by' => null,
        ]);

        return back()->with('success', 'Pengajuan ditandai belum diproses.');
    }
}
