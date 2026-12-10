<?php

namespace App\Http\Controllers;

use App\Actions\CloseMemoAction;
use App\Actions\CreateMemoAction;
use App\Actions\CreateMemoAspectAction;
use App\Actions\GenerateMemoPdfAction;
use App\Actions\MarkMemoReceivedAction;
use App\Actions\UpdateMemoAction;
use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStatus;
use App\Enums\InspectionStatus;
use App\Enums\MemoStatus;
use App\Enums\ProjectRole;
use App\Exports\MemosExport;
use App\Http\Requests\ApproveMemoRequest;
use App\Http\Requests\CancelMemoSubmissionRequest;
use App\Http\Requests\CloseMemoRequest;
use App\Http\Requests\MarkMemoReceivedRequest;
use App\Http\Requests\RejectMemoRequest;
use App\Http\Requests\ShowMemoPdfRequest;
use App\Http\Requests\StoreMemoAspectRequest;
use App\Http\Requests\StoreMemoRequest;
use App\Http\Requests\SubmitMemoRequest;
use App\Http\Requests\UpdateMemoRequest;
use App\Models\ApprovalSetting;
use App\Models\Inspection;
use App\Models\InspectionGroup;
use App\Models\InspectionPhoto;
use App\Models\Memo;
use App\Models\MemoPhoto;
use App\Models\Project;
use App\Models\User;
use App\Services\ActiveProjectService;
use App\Services\ApprovalService;
use App\Services\InspectionGroupService;
use App\Services\MemoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MemoController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $project = app(ActiveProjectService::class)->current($user);
        abort_if($project === null, 404);

        $groups = app(InspectionGroupService::class)->groupsFor($user, $project);
        ['query' => $query, 'filters' => $filters] = $this->filteredMemos($request, $user, $project, $groups);

        $showIssuer = $user->hasProjectRole($project, [
            ProjectRole::Coordinator,
            ProjectRole::ProjectHead,
            ProjectRole::ProjectAdmin,
        ]);

        $countsQuery = Memo::query()->forProject($project->id);
        $counts = [
            'published' => (clone $countsQuery)->whereNotNull('document_number')->count(),
            'draft' => (clone $countsQuery)->whereNull('document_number')->count(),
        ];

        $memos = $query
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Memo $memo) => [
                'id' => $memo->id,
                'document_number' => $memo->document_number,
                'status' => $memo->status?->value,
                'approval_status' => $memo->approval_status->value,
                'is_overdue' => $memo->isOverdue(),
                'is_due_soon' => $memo->isDueSoon(),
                'needs_receipt_confirmation' => $memo->needsReceiptConfirmation(),
                'needs_receipt_reminder' => $memo->needsReceiptReminder(),
                'issued_at' => $memo->issued_at?->toDateString(),
                'received_at' => $memo->received_at?->toDateString(),
                'deadline_at' => $memo->deadlineAt()?->toDateString(),
                'work_name' => $memo->work_name,
                'work_area' => $memo->work_area,
                'addressee' => $memo->addressee,
                'issuer_name' => $memo->issuer_name,
                'issuer_position' => $memo->issuer_position,
                'aspects' => $memo->aspects
                    ->map(fn ($aspect) => ['id' => $aspect->id, 'name' => $aspect->name])
                    ->values()
                    ->all(),
                'inspection' => $memo->inspection
                    ? ['id' => $memo->inspection->id, 'document_number' => $memo->inspection->document_number]
                    : null,
                'group' => $memo->inspection?->group
                    ? ['id' => $memo->inspection->group->id, 'name' => $memo->inspection->group->name]
                    : null,
            ]);

        return Inertia::render('memos/index', [
            'memos' => $memos,
            'groups' => $groups->map(fn ($group) => ['id' => $group->id, 'name' => $group->name]),
            'aspects' => $project->aspects()->active()->get(['id', 'name']),
            'open_inspections' => $project->inspections()
                ->where('status', InspectionStatus::Open)
                ->orderByDesc('inspected_at')
                ->get(['id', 'document_number', 'work_name', 'work_area'])
                ->map(fn (Inspection $inspection) => [
                    'id' => $inspection->id,
                    'document_number' => $inspection->document_number,
                    'work_name' => $inspection->work_name,
                    'work_area' => $inspection->work_area,
                ]),
            'filters' => $filters,
            'counts' => $counts,
            'show_issuer' => $showIssuer,
            'can_create_memo' => Gate::allows('create', Memo::class),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        Gate::authorize('viewAny', Memo::class);

        $user = $request->user();
        $project = app(ActiveProjectService::class)->current($user);
        abort_if($project === null, 404);

        $groups = app(InspectionGroupService::class)->groupsFor($user, $project);
        ['query' => $query] = $this->filteredMemos($request, $user, $project, $groups);

        return Excel::download(
            new MemosExport($query, $project->name, $project->code),
            'memo-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    /**
     * @param  Collection<int, InspectionGroup>  $groups
     * @return array{query: Builder<Memo>, filters: array<string, mixed>}
     */
    private function filteredMemos(Request $request, User $user, Project $project, Collection $groups): array
    {
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('search', ''));
        $aspect = $request->query('aspect');
        $scope = (string) $request->query('scope', 'published');

        if (! in_array($scope, ['published', 'draft'], true)) {
            $scope = 'published';
        }

        $defaultGroupScope = $user->hasProjectRole($project, [ProjectRole::Inspector]) ? 'mine' : 'all';
        $groupScope = (string) $request->query('group_scope', $defaultGroupScope);

        if (! in_array($groupScope, ['mine', 'all'], true)) {
            $groupScope = $defaultGroupScope;
        }

        $groupId = $request->query('group_id');
        $groupId = is_numeric($groupId) && $groups->contains('id', (int) $groupId)
            ? (int) $groupId
            : null;

        $period = (string) $request->query('period', 'all');
        $period = in_array($period, ['all', '7d', '30d', '90d', 'month'], true) ? $period : 'all';
        $periodStart = match ($period) {
            '7d' => now()->subDays(6)->startOfDay()->toDateTimeString(),
            '30d' => now()->subDays(29)->startOfDay()->toDateTimeString(),
            '90d' => now()->subDays(89)->startOfDay()->toDateTimeString(),
            'month' => now()->startOfMonth()->toDateTimeString(),
            default => null,
        };

        $category = $request->query('category');
        $category = is_numeric($category) ? (int) $category : null;
        $aging = (string) $request->query('aging', 'all');
        $aging = in_array($aging, ['all', 'lt7', '7to13', 'gte14'], true) ? $aging : 'all';
        $receipt = (string) $request->query('receipt', '');
        $receipt = in_array($receipt, ['pending'], true) ? $receipt : '';

        $query = Memo::query()
            ->forProject($project->id)
            ->with([
                'aspects:id,name',
                'inspection:id,project_id,group_id,document_number',
                'inspection.group:id,name',
            ])
            ->when($scope === 'published', fn ($query) => $query->whereNotNull('document_number'))
            ->when($scope === 'draft', fn ($query) => $query->whereNull('document_number'))
            ->when($status === 'overdue', fn ($query) => $query->overdue())
            ->when(in_array($status, ['open', 'closed'], true), fn ($query) => $query->where('status', $status))
            ->when(
                in_array($status, ['draft', 'pending', 'rejected'], true),
                fn ($query) => $query->where('approval_status', $status),
            )
            ->when($receipt === 'pending', fn ($query) => $query->open()->whereNull('received_at'))
            ->when($aspect, fn ($query) => $query->whereHas(
                'aspects',
                fn ($query) => $query->whereKey($aspect),
            ))
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $query->where('document_number', 'like', "%{$search}%")
                    ->orWhere('work_name', 'like', "%{$search}%")
                    ->orWhere('work_area', 'like', "%{$search}%")
                    ->orWhere('addressee', 'like', "%{$search}%");
            }))
            ->when(
                $groupScope === 'mine' && $groupId === null && $groups->isNotEmpty(),
                fn ($query) => $query->whereHas(
                    'inspection',
                    fn ($query) => $query->whereIn('group_id', $groups->pluck('id')),
                ),
            )
            ->when(
                $groupId !== null,
                fn ($query) => $query->whereHas(
                    'inspection',
                    fn ($query) => $query->where('group_id', $groupId),
                ),
            )
            ->when($periodStart !== null, fn ($query) => $query->where('created_at', '>=', $periodStart))
            ->when(
                $category !== null,
                fn ($query) => $query->whereHas(
                    'inspection',
                    fn ($query) => $query->where('category_id', $category),
                ),
            )
            ->when(
                $aging === 'lt7',
                fn ($query) => $query->whereHas(
                    'inspection',
                    fn ($query) => $query->where('inspected_at', '>=', now()->subDays(7)),
                ),
            )
            ->when(
                $aging === '7to13',
                fn ($query) => $query->whereHas(
                    'inspection',
                    fn ($query) => $query
                        ->where('inspected_at', '<', now()->subDays(7))
                        ->where('inspected_at', '>=', now()->subDays(14)),
                ),
            )
            ->when(
                $aging === 'gte14',
                fn ($query) => $query->whereHas(
                    'inspection',
                    fn ($query) => $query->where('inspected_at', '<', now()->subDays(14)),
                ),
            )
            ->when($scope === 'published', fn ($query) => $query->orderByDesc('issued_at'))
            ->orderByDesc('id');

        return [
            'query' => $query,
            'filters' => [
                'scope' => $scope,
                'status' => $status,
                'search' => $search,
                'aspect' => $aspect,
                'group_scope' => $groupScope,
                'group_id' => $groupId !== null ? (string) $groupId : '',
                'period' => $period,
                'category' => $category !== null ? (string) $category : '',
                'aging' => $aging,
                'receipt' => $receipt,
            ],
        ];
    }

    public function create(Request $request): Response
    {
        $user = $request->user();
        $project = app(ActiveProjectService::class)->current($user);
        abort_if($project === null, 404);

        Gate::authorize('create', Memo::class);

        $inspection = Inspection::query()
            ->with(['photos' => fn ($query) => $query->where('type', 'finding')->orderBy('sort_order')])
            ->findOrFail((int) $request->query('inspection', 0));

        abort_unless(
            $inspection->project_id === $project->id && $inspection->status === InspectionStatus::Open,
            404,
        );

        $membership = $project->users()->whereKey($user->id)->first();

        return Inertia::render('memos/create', [
            'inspection' => [
                'id' => $inspection->id,
                'document_number' => $inspection->document_number,
                'work_package_id' => $inspection->work_package_id,
                'work_name' => $inspection->work_name,
                'work_area' => $inspection->work_area,
                'description' => $inspection->description,
                'follow_up' => $inspection->follow_up,
                'inspected_at' => $inspection->inspected_at->toDateString(),
                'photos' => $inspection->photos->map(fn (InspectionPhoto $photo) => [
                    'id' => $photo->id,
                    'url' => route('findings.photo', $photo->id),
                    'original_name' => $photo->original_name,
                    'caption' => $photo->caption,
                ])->values()->all(),
            ],
            'aspects' => $project->aspects()->active()->get(['id', 'name']),
            'work_packages' => $project->workPackages()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'contractor', 'attention_to'])
                ->all(),
            'default_issuer' => [
                'name' => $user->name,
                'position' => $membership?->pivot->position_title ?? $user->position_title,
            ],
            'cc_options' => ['Owner', 'PM', 'Site Manager'],
            'approval_required' => ApprovalSetting::isMemoRequired($project),
            'memo' => null,
        ]);
    }

    public function edit(Request $request, Memo $memo): Response
    {
        Gate::authorize('update', $memo);

        $user = $request->user();
        $project = app(ActiveProjectService::class)->current($user);
        abort_if($project === null || $project->id !== $memo->project_id, 404);

        $memo->loadMissing([
            'inspection' => fn ($query) => $query->with([
                'photos' => fn ($photoQuery) => $photoQuery->where('type', 'finding')->orderBy('sort_order'),
            ]),
            'photos.sourcePhoto:id,original_name',
        ]);

        $inspection = $memo->inspection;
        $membership = $project->users()->whereKey($user->id)->first();

        return Inertia::render('memos/create', [
            'inspection' => [
                'id' => $inspection->id,
                'document_number' => $inspection->document_number,
                'work_package_id' => $inspection->work_package_id,
                'work_name' => $inspection->work_name,
                'work_area' => $inspection->work_area,
                'description' => $inspection->description,
                'follow_up' => $inspection->follow_up,
                'inspected_at' => $inspection->inspected_at->toDateString(),
                'photos' => $inspection->photos->map(fn (InspectionPhoto $photo) => [
                    'id' => $photo->id,
                    'url' => route('findings.photo', $photo->id),
                    'original_name' => $photo->original_name,
                    'caption' => $photo->caption,
                ])->values()->all(),
            ],
            'aspects' => $project->aspects()->active()->get(['id', 'name']),
            'work_packages' => $project->workPackages()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'contractor', 'attention_to'])
                ->all(),
            'default_issuer' => [
                'name' => $user->name,
                'position' => $membership?->pivot->position_title ?? $user->position_title,
            ],
            'cc_options' => ['Owner', 'PM', 'Site Manager'],
            'approval_required' => ApprovalSetting::isMemoRequired($project),
            'memo' => [
                'id' => $memo->id,
                'approval_status' => $memo->approval_status->value,
                'aspect_ids' => $memo->aspects()->pluck('memo_aspects.id')->all(),
                'addressee' => $memo->addressee,
                'attention_to' => $memo->attention_to,
                'work_package_id' => $memo->work_package_id,
                'work_name' => $memo->work_name,
                'work_name_needs_review' => $memo->work_name_needs_review,
                'work_area' => $memo->work_area,
                'body' => $memo->body,
                'instruction' => $memo->instruction,
                'cc' => $memo->cc ?? [],
                'deadline_days' => $memo->deadline_days,
                'issued_at' => $memo->issued_at?->toDateString() ?? now()->toDateString(),
                'source_photo_ids' => $memo->photos
                    ->pluck('source_photo_id')
                    ->filter()
                    ->map(fn (int $id) => $id)
                    ->values()
                    ->all(),
                'photos' => $memo->photos->map(fn (MemoPhoto $photo) => [
                    'id' => $photo->id,
                    'url' => route('memos.photo', $photo->id),
                    'original_name' => $photo->original_name,
                    'caption' => $photo->caption,
                    'from_sir' => $photo->source_photo_id !== null,
                ])->values()->all(),
            ],
        ]);
    }

    public function storeAspect(
        StoreMemoAspectRequest $request,
        CreateMemoAspectAction $action,
    ): JsonResponse {
        $project = app(ActiveProjectService::class)->current($request->user());
        abort_if($project === null, 404);

        $aspect = $action->execute($project, (string) $request->validated('name'));

        return response()->json([
            'aspect' => [
                'id' => $aspect->id,
                'name' => $aspect->name,
            ],
        ], 201);
    }

    public function store(
        StoreMemoRequest $request,
        CreateMemoAction $action,
        ApprovalService $approvals,
    ): RedirectResponse {
        $inspection = Inspection::query()->findOrFail($request->validated('inspection_id'));

        $memo = $action->execute($request->user(), $inspection, $request->validated());

        $submitted = $request->validated('intent') === 'submit'
            && ApprovalSetting::isMemoRequired($inspection->project);

        if ($submitted) {
            $approvals->submit($request->user(), $memo);
        }

        return redirect()->route('memos.show', $memo)
            ->with('success', $submitted
                ? 'Memo berhasil dibuat dan diajukan untuk persetujuan.'
                : 'Memo berhasil dibuat.');
    }

    public function update(
        UpdateMemoRequest $request,
        Memo $memo,
        UpdateMemoAction $action,
        ApprovalService $approvals,
    ): RedirectResponse {
        $action->execute($request->user(), $memo, $request->validated());

        $submitted = $request->validated('intent') === 'submit'
            && ApprovalSetting::isMemoRequired($memo->project);

        if ($submitted) {
            $approvals->submit($request->user(), $memo);
        }

        return redirect()->route('memos.show', $memo)
            ->with('success', $submitted
                ? 'Draft memo berhasil diperbarui dan diajukan untuk persetujuan.'
                : 'Draft memo berhasil diperbarui.');
    }

    public function submit(
        SubmitMemoRequest $request,
        Memo $memo,
        ApprovalService $approvals,
    ): RedirectResponse {
        $approvals->submit($request->user(), $memo, $request->validated('note'));

        return redirect()->route('memos.show', $memo)
            ->with('success', 'Memo diajukan untuk persetujuan.');
    }

    public function cancelSubmission(
        CancelMemoSubmissionRequest $request,
        Memo $memo,
        ApprovalService $approvals,
    ): RedirectResponse {
        $approvals->cancel($request->user(), $memo);

        return redirect()->route('memos.show', $memo)
            ->with('success', 'Pengajuan dibatalkan. Memo kembali ke draft.');
    }

    public function approve(
        ApproveMemoRequest $request,
        Memo $memo,
        ApprovalService $approvals,
    ): RedirectResponse {
        $approvals->approve($request->user(), $memo, $request->validated('note'));

        return redirect()->route('memos.show', $memo)
            ->with('success', 'Memo disetujui dan nomor resmi telah terbit.');
    }

    public function reject(
        RejectMemoRequest $request,
        Memo $memo,
        ApprovalService $approvals,
    ): RedirectResponse {
        $approvals->reject($request->user(), $memo, $request->validated('decision_note'));

        return redirect()->route('memos.show', $memo)
            ->with('success', 'Memo ditolak. Catatan penolakan tersimpan.');
    }

    public function pdf(ShowMemoPdfRequest $request, Memo $memo): StreamedResponse
    {
        $mode = $request->validated('mode', 'draft');
        $pdf = app(GenerateMemoPdfAction::class)->execute($request->user(), $memo, $mode);

        if ($request->boolean('preview')) {
            return response()->stream(function () use ($pdf): void {
                echo $pdf;
            }, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline',
                'Cache-Control' => 'no-store',
            ]);
        }

        return response()->streamDownload(function () use ($pdf): void {
            echo $pdf;
        }, $this->memoPdfFileName($memo, $mode), [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function show(Request $request, Memo $memo): Response
    {
        Gate::authorize('view', $memo);

        $memo->load([
            'aspects:id,name',
            'inspection:id,project_id,group_id,created_by,document_number,status,work_area',
            'inspection.group:id,name',
            'activityLogs' => fn ($query) => $query->with('actor:id,name')->latest('id'),
            'creator:id,name',
            'closer:id,name',
            'photos' => fn ($query) => $query->with('sourcePhoto:id,original_name'),
            'statusLogs' => fn ($query) => $query->with('changedBy:id,name'),
            'approvals' => fn ($query) => $query->with(['submitter:id,name', 'decider:id,name']),
        ]);

        $inspection = $memo->inspection;
        $isPublished = $memo->isPublished();

        return Inertia::render('memos/show', [
            'memo' => [
                'id' => $memo->id,
                'document_number' => $memo->document_number,
                'status' => $memo->status?->value,
                'approval_status' => $memo->approval_status->value,
                'is_published' => $isPublished,
                'is_overdue' => $memo->isOverdue(),
                'is_due_soon' => $memo->isDueSoon(),
                'needs_receipt_confirmation' => $memo->needsReceiptConfirmation(),
                'needs_receipt_reminder' => $memo->needsReceiptReminder(),
                'issuer_name' => $memo->issuer_name,
                'issuer_position' => $memo->issuer_position,
                'addressee' => $memo->addressee,
                'attention_to' => $memo->attention_to,
                'work_name' => $memo->work_name,
                'work_area' => $memo->work_area,
                'body' => $memo->body,
                'instruction' => $memo->instruction,
                'cc' => $memo->cc ?? [],
                'deadline_days' => $memo->deadline_days,
                'issued_at' => $memo->issued_at?->toDateString(),
                'received_at' => $memo->received_at?->toDateString(),
                'deadline_at' => $memo->deadlineAt()?->toDateString(),
                'closed_at' => $memo->closed_at?->toISOString(),
                'closing_note' => $memo->closing_note,
                'aspects' => $memo->aspects
                    ->map(fn ($aspect) => ['id' => $aspect->id, 'name' => $aspect->name])
                    ->values()
                    ->all(),
                'inspection' => [
                    'id' => $inspection->id,
                    'document_number' => $inspection->document_number,
                    'status' => $inspection->status->value,
                    'group' => $inspection->group
                        ? ['id' => $inspection->group->id, 'name' => $inspection->group->name]
                        : null,
                ],
                'photos' => $memo->photos->map(fn (MemoPhoto $photo) => [
                    'id' => $photo->id,
                    'type' => $photo->type->value,
                    'url' => route('memos.photo', $photo->id),
                    'original_name' => $photo->original_name,
                    'caption' => $photo->caption,
                    'from_sir' => $photo->source_photo_id !== null,
                    'source_photo_id' => $photo->source_photo_id,
                ])->values()->all(),
                'status_logs' => $memo->statusLogs->map(fn ($log) => [
                    'id' => $log->id,
                    'from_status' => $log->from_status,
                    'to_status' => $log->to_status,
                    'note' => $log->note,
                    'changed_by' => $log->changedBy?->name,
                    'created_at' => $log->created_at->toISOString(),
                ])->values()->all(),
                'activity_logs' => $memo->activityLogs->map(fn ($log) => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'changes' => $log->changes,
                    'actor_name' => $log->actor?->name,
                    'created_at' => $log->created_at->toISOString(),
                ])->values()->all(),
            ],
            'approval' => [
                'submission_note' => $memo->extra_data['submission_note'] ?? null,
                'decision_note' => $memo->approval_status === ApprovalStatus::Rejected
                    ? $memo->approvals
                        ->firstWhere('status', ApprovalDecision::Rejected)?->decision_note
                    : null,
                'history' => $memo->approvals->map(fn ($approval) => [
                    'id' => $approval->id,
                    'round' => $approval->round,
                    'status' => $approval->status->value,
                    'note' => $approval->decision_note,
                    'submitted_by' => $approval->submitter?->name,
                    'decided_by' => $approval->decider?->name,
                    'decided_at' => $approval->decided_at?->toISOString(),
                ])->values()->all(),
            ],
            'permissions' => [
                'can_submit' => Gate::allows('submit', $memo),
                'can_cancel_submission' => Gate::allows('cancelSubmission', $memo),
                'can_update' => Gate::allows('update', $memo),
                'can_approve' => Gate::allows('approve', $memo),
                'can_reject' => Gate::allows('reject', $memo),
                'pdf_url' => route('memos.pdf', [
                    'memo' => $memo,
                    'mode' => $isPublished ? 'final' : 'draft',
                ]),
                'can_mark_received' => $memo->status === MemoStatus::Open && Gate::allows('markReceived', $memo),
                'can_close' => Gate::allows('close', $memo),
                'can_close_inspection' => $inspection->status === InspectionStatus::Open
                    && app(MemoService::class)->allOtherMemosClosed($memo),
            ],
        ]);
    }

    public function markReceived(
        MarkMemoReceivedRequest $request,
        Memo $memo,
        MarkMemoReceivedAction $action,
    ): RedirectResponse {
        $action->execute($request->user(), $memo, $request->validated('received_at'));

        return back()->with('success', 'Tanggal diterima berhasil disimpan.');
    }

    public function close(
        CloseMemoRequest $request,
        Memo $memo,
        CloseMemoAction $action,
    ): RedirectResponse {
        $result = $action->execute($request->user(), $memo, $request->validated());

        $message = $result['inspection_closed']
            ? 'Memo berhasil di-closing dan SIR terkait turut ditutup.'
            : 'Memo berhasil di-closing.';

        return redirect()->route('memos.show', $memo)->with('success', $message);
    }

    public function photo(Request $request, MemoPhoto $photo): StreamedResponse
    {
        $photo->loadMissing('memo');

        abort_unless(
            $request->user()->projects()->where('projects.id', $photo->memo->project_id)->exists(),
            403,
        );

        return response()->streamDownload(function () use ($photo): void {
            $stream = Storage::disk($photo->disk)->readStream($photo->path);

            if ($stream !== false) {
                fpassthru($stream);
                fclose($stream);
            }
        }, $photo->original_name ?? 'photo.jpg', [
            'Content-Type' => $photo->mime_type ?? 'application/octet-stream',
        ]);
    }

    private function memoPdfFileName(Memo $memo, string $mode): string
    {
        $number = $memo->document_number ?? 'draft-'.$memo->id;

        return 'MEMO-'.preg_replace('/[^A-Za-z0-9]+/', '-', $number).'-'.$mode.'.pdf';
    }
}
