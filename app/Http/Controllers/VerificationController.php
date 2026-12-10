<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalDecision;
use App\Models\Approval;
use App\Models\Memo;
use Inertia\Inertia;
use Inertia\Response;

class VerificationController extends Controller
{
    public function show(string $token): Response
    {
        $approval = Approval::query()
            ->with([
                'approvable' => fn ($query) => $query->with('project:id,code,name'),
                'decider:id,name',
            ])
            ->where('verification_token', $token)
            ->where('status', ApprovalDecision::Approved)
            ->firstOrFail();

        $memo = $approval->approvable;
        abort_unless(
            $memo instanceof Memo
                && $memo->document_number !== null
                && $memo->approval_status->isPublished(),
            404,
        );

        return Inertia::render('verification/show', [
            'verification' => [
                'document_number' => $memo->document_number,
                'project' => [
                    'code' => $memo->project->code,
                    'name' => $memo->project->name,
                ],
                'approved_at' => $approval->decided_at?->toISOString(),
                'approver' => [
                    'name' => $approval->approver_name ?? $approval->decider?->name,
                    'position' => $approval->approver_position,
                    'job_title' => $approval->approver_job_title,
                ],
            ],
        ]);
    }
}
