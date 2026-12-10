<?php

namespace App\Http\Controllers;

use App\Enums\ProjectActivationRequestStatus;
use App\Http\Requests\StoreProjectActivationRequest;
use App\Models\ProjectActivationRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProjectActivationRequestController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('project-activation-requests/create');
    }

    public function store(StoreProjectActivationRequest $request): RedirectResponse
    {
        $data = $request->validated();

        ProjectActivationRequest::create([
            'project_code' => $data['project_code'],
            'requester_nrp' => $data['requester_nrp'],
            'requester_name' => $data['requester_name'],
            'status' => ProjectActivationRequestStatus::Pending,
        ]);

        return redirect()
            ->route('project-activation-request.create')
            ->with('success', 'Pengajuan aktivasi proyek berhasil dikirim. Administrator akan menindaklanjutinya.');
    }
}
