<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalDecision;
use App\Models\Approval;
use App\Models\Memo;
use App\Models\MemoPhoto;
use App\Services\ActiveProjectService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ApprovalController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Approval::class);

        $project = app(ActiveProjectService::class)->current($request->user());
        abort_if($project === null, 404);

        $approvals = Approval::query()
            ->where('project_id', $project->id)
            ->where('status', ApprovalDecision::Pending)
            ->where('submitted_by', '!=', $request->user()->id)
            ->with([
                'approvable' => fn ($query) => $query->with([
                    'aspects:id,name',
                    'inspection:id,document_number,work_area',
                ]),
                'submitter:id,name',
            ])
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString()
            ->through(function (Approval $approval): array {
                $memo = $approval->approvable;
                abort_unless($memo instanceof Memo, 404);

                return [
                    'id' => $approval->id,
                    'round' => $approval->round,
                    'submitted_at' => $approval->submitted_at?->toISOString(),
                    'submitted_by' => $approval->submitter?->name,
                    'memo' => [
                        'id' => $memo->id,
                        'document_number' => $memo->document_number,
                        'work_name' => $memo->work_name,
                        'work_area' => $memo->work_area,
                        'addressee' => $memo->addressee,
                        'aspects' => $memo->aspects->pluck('name')->values()->all(),
                        'inspection' => $memo->inspection?->document_number,
                        'pdf_url' => route('memos.pdf', ['memo' => $memo, 'mode' => 'draft']),
                    ],
                ];
            });

        return Inertia::render('approvals/index', [
            'approvals' => $approvals,
            'pending_count' => $approvals->total(),
        ]);
    }

    public function show(Approval $approval): Response
    {
        Gate::authorize('view', $approval);

        $approval->loadMissing([
            'approvable' => fn ($query) => $query->with([
                'aspects:id,name',
                'inspection:id,document_number,work_area,inspected_at',
                'creator:id,name',
                'photos' => fn ($query) => $query->with('sourcePhoto:id,original_name'),
            ]),
            'submitter:id,name',
        ]);

        $memo = $approval->approvable;
        abort_unless($memo instanceof Memo, 404);

        return Inertia::render('approvals/show', [
            'approval' => [
                'id' => $approval->id,
                'round' => $approval->round,
                'status' => $approval->status->value,
                'submitted_at' => $approval->submitted_at?->toISOString(),
                'submitted_by' => $approval->submitter?->name,
                'decision_note' => $approval->decision_note,
            ],
            'memo' => [
                'id' => $memo->id,
                'document_number' => $memo->document_number,
                'approval_status' => $memo->approval_status->value,
                'issuer_name' => $memo->issuer_name,
                'issuer_position' => $memo->issuer_position,
                'addressee' => $memo->addressee,
                'attention_to' => $memo->attention_to,
                'work_name' => $memo->work_name,
                'work_area' => $memo->work_area,
                'body' => $memo->body,
                'instruction' => $memo->instruction,
                'deadline_days' => $memo->deadline_days,
                'aspects' => $memo->aspects->pluck('name')->values()->all(),
                'inspection' => $memo->inspection
                    ? [
                        'id' => $memo->inspection->id,
                        'document_number' => $memo->inspection->document_number,
                        'work_area' => $memo->inspection->work_area,
                    ]
                    : null,
                'photos' => $memo->photos->map(fn (MemoPhoto $photo) => [
                    'id' => $photo->id,
                    'type' => $photo->type->value,
                    'url' => route('memos.photo', $photo->id),
                    'original_name' => $photo->original_name,
                    'caption' => $photo->caption,
                    'from_sir' => $photo->source_photo_id !== null,
                    'source_photo_id' => $photo->source_photo_id,
                ])->values()->all(),
            ],
            'pdf_url' => route('memos.pdf', ['memo' => $memo, 'mode' => 'draft']),
            'preview_url' => route('memos.pdf', ['memo' => $memo, 'mode' => 'draft', 'preview' => true]),
            'permissions' => [
                'can_approve' => Gate::allows('approve', $memo),
                'can_reject' => Gate::allows('reject', $memo),
            ],
        ]);
    }
}
