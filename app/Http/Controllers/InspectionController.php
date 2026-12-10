<?php

namespace App\Http\Controllers;

use App\Actions\CreateWorkAreaAction;
use App\Actions\CreateWorkPackageAction;
use App\Actions\GenerateInspectionPdfAction;
use App\Enums\DocumentType;
use App\Enums\InspectionStatus;
use App\Enums\PhotoType;
use App\Enums\ProjectRole;
use App\Exports\InspectionsExport;
use App\Http\Requests\ShowInspectionPdfRequest;
use App\Http\Requests\StoreInspectionRequest;
use App\Http\Requests\StoreWorkAreaRequest;
use App\Http\Requests\StoreWorkPackageRequest;
use App\Models\Inspection;
use App\Models\InspectionGroup;
use App\Models\InspectionPhoto;
use App\Models\InspectionStatusLog;
use App\Models\Memo;
use App\Models\Project;
use App\Models\User;
use App\Services\ActiveProjectService;
use App\Services\DocumentNumberService;
use App\Services\InspectionGroupService;
use App\Services\MemoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InspectionController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $project = app(ActiveProjectService::class)->current($user);
        abort_if($project === null, 404);

        $groups = app(InspectionGroupService::class)->groupsFor($user, $project);
        ['query' => $query, 'filters' => $filters] = $this->filteredInspections($request, $user, $project, $groups);

        $inspections = $query
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Inspection $i) => [
                'id' => $i->id,
                'document_number' => $i->document_number,
                'status' => $i->status->value,
                'work_name' => $i->work_name,
                'work_area' => $i->work_area,
                'inspected_at' => $i->inspected_at->toISOString(),
                'category' => $i->category
                    ? ['id' => $i->category->id, 'name' => $i->category->name]
                    : null,
                'group' => $i->group
                    ? ['id' => $i->group->id, 'name' => $i->group->name]
                    : null,
                'finding_photos_count' => $i->finding_photos_count,
            ]);

        return Inertia::render('findings/index', [
            'inspections' => $inspections,
            'groups' => $groups->map(fn ($group) => ['id' => $group->id, 'name' => $group->name]),
            'project' => ['id' => $project->id, 'name' => $project->name, 'code' => $project->code],
            'filters' => $filters,
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        Gate::authorize('viewAny', Inspection::class);

        $user = $request->user();
        $project = app(ActiveProjectService::class)->current($user);
        abort_if($project === null, 404);

        $groups = app(InspectionGroupService::class)->groupsFor($user, $project);
        ['query' => $query] = $this->filteredInspections($request, $user, $project, $groups);

        return Excel::download(
            new InspectionsExport($query, $project->name, $project->code),
            'sir-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    /**
     * @param  Collection<int, InspectionGroup>  $groups
     * @return array{query: Builder<Inspection>, filters: array<string, mixed>}
     */
    private function filteredInspections(Request $request, User $user, Project $project, Collection $groups): array
    {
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

        $query = Inspection::query()
            ->forProject($project->id)
            ->with(['category:id,name', 'group:id,name'])
            ->withCount('findingPhotos')
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->input('search'), fn ($q, $search) => $q->where(function ($q) use ($search) {
                $q->where('document_number', 'like', "%{$search}%")
                    ->orWhere('work_name', 'like', "%{$search}%")
                    ->orWhere('work_area', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            }))
            ->when(
                $groupScope === 'mine' && $groupId === null && $groups->isNotEmpty(),
                fn ($q) => $q->whereIn('group_id', $groups->pluck('id')),
            )
            ->when($groupId !== null, fn ($q) => $q->where('group_id', $groupId))
            ->when($periodStart !== null, fn ($q) => $q->where('created_at', '>=', $periodStart))
            ->when($category !== null, fn ($q) => $q->where('category_id', $category))
            ->when($aging === 'lt7', fn ($q) => $q->where('inspected_at', '>=', now()->subDays(7)))
            ->when($aging === '7to13', fn ($q) => $q
                ->where('inspected_at', '<', now()->subDays(7))
                ->where('inspected_at', '>=', now()->subDays(14)))
            ->when($aging === 'gte14', fn ($q) => $q->where('inspected_at', '<', now()->subDays(14)))
            ->orderByDesc('inspected_at')
            ->orderByDesc('id');

        return [
            'query' => $query,
            'filters' => [
                'status' => $request->input('status'),
                'search' => $request->input('search'),
                'group_scope' => $groupScope,
                'group_id' => $groupId !== null ? (string) $groupId : '',
                'period' => $period,
                'category' => $category !== null ? (string) $category : '',
                'aging' => $aging,
            ],
        ];
    }

    public function create(Request $request): Response
    {
        $user = $request->user();
        $project = app(ActiveProjectService::class)->current($user);
        abort_if($project === null, 404);

        Gate::authorize('create', Inspection::class);

        $membership = $project->users()->whereKey($user->id)->first();

        return Inertia::render('findings/create', [
            'categories' => $project->categories()->active()->get(['id', 'name']),
            'work_packages' => $project->workPackages()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name']),
            'work_areas' => $project->workAreas()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name']),
            'groups' => app(InspectionGroupService::class)
                ->groupsFor($user, $project)
                ->map(fn ($group) => ['id' => $group->id, 'name' => $group->name]),
            'default_inspector' => [
                'name' => $user->name,
                'position' => $membership?->pivot->position_title ?? $user->position_title,
            ],
        ]);
    }

    public function storeWorkPackage(
        StoreWorkPackageRequest $request,
        CreateWorkPackageAction $action,
    ): JsonResponse {
        $project = app(ActiveProjectService::class)->current($request->user());
        abort_if($project === null, 404);

        $workPackage = $action->execute($project, (string) $request->validated('name'));

        return response()->json([
            'work_package' => [
                'id' => $workPackage->id,
                'name' => $workPackage->name,
            ],
        ], 201);
    }

    public function storeWorkArea(
        StoreWorkAreaRequest $request,
        CreateWorkAreaAction $action,
    ): JsonResponse {
        $project = app(ActiveProjectService::class)->current($request->user());
        abort_if($project === null, 404);

        $workArea = $action->execute($project, (string) $request->validated('name'));

        return response()->json([
            'work_area' => [
                'id' => $workArea->id,
                'name' => $workArea->name,
            ],
        ], 201);
    }

    public function store(StoreInspectionRequest $request): RedirectResponse
    {
        $user = $request->user();
        $project = app(ActiveProjectService::class)->current($user);
        abort_if($project === null, 404);

        $data = $request->validated();
        $inspectedAt = now()->parse($data['inspected_at']);
        $workPackage = $project->workPackages()->findOrFail($data['work_package_id']);
        $workAreaMaster = $project->workAreas()->findOrFail($data['work_area_id']);
        $membership = $project->users()->whereKey($user->id)->first();
        $inspectorPosition = $data['inspector_position']
            ?? $membership?->pivot->position_title
            ?? $user->position_title;
        $selectedGroup = filled($data['group_id'] ?? null)
            ? $project->inspectionGroups()->whereKey($data['group_id'])->firstOrFail()
            : app(InspectionGroupService::class)->defaultGroupFor($user, $project);

        abort_if($selectedGroup === null, 403, 'Anda tidak memiliki kelompok pemeriksaan aktif.');

        DB::transaction(function () use ($user, $project, $data, $inspectedAt, $inspectorPosition, $workPackage, $workAreaMaster, $request, $selectedGroup) {
            $number = app(DocumentNumberService::class)->next($project, $inspectedAt, DocumentType::Inspection);

            $inspection = Inspection::create([
                'project_id' => $project->id,
                'document_number' => $number,
                'category_id' => $data['category_id'],
                'group_id' => $selectedGroup->id,
                'created_by' => $user->id,
                'inspector_name' => $data['inspector_name'],
                'inspector_position' => $inspectorPosition,
                'inspected_at' => $inspectedAt,
                'work_area' => $workAreaMaster->name,
                'work_name' => $workPackage->name,
                'work_package_id' => $workPackage->id,
                'work_area_id' => $workAreaMaster->id,
                'description' => $data['description'],
                'follow_up' => $data['follow_up'] ?? null,
                'status' => InspectionStatus::Open->value,
            ]);

            foreach ($request->file('photos', []) as $index => $file) {
                $path = $file->store("inspections/{$inspection->id}", 'local');

                InspectionPhoto::create([
                    'inspection_id' => $inspection->id,
                    'type' => PhotoType::Finding->value,
                    'disk' => 'local',
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'size_bytes' => $file->getSize(),
                    'caption' => $data['captions'][$index] ?? null,
                    'sort_order' => $index,
                    'uploaded_by' => $user->id,
                ]);
            }

            InspectionStatusLog::create([
                'inspection_id' => $inspection->id,
                'from_status' => null,
                'to_status' => InspectionStatus::Open->value,
                'changed_by' => $user->id,
            ]);
        });

        return redirect()->route('findings.index')
            ->with('success', 'Temuan berhasil disimpan.');
    }

    public function pdf(ShowInspectionPdfRequest $request, Inspection $inspection): StreamedResponse
    {
        $report = app(GenerateInspectionPdfAction::class)->execute($request->user(), $inspection);
        $contents = Storage::disk('local')->get($report->file_path);

        abort_if($contents === null, 500, 'PDF SIR tidak ditemukan.');

        return response()->streamDownload(function () use ($contents): void {
            echo $contents;
        }, $this->pdfFileName($inspection, $report->version), [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function show(Request $request, Inspection $inspection): Response
    {
        $user = $request->user();

        abort_unless(
            $user->projects()->where('projects.id', $inspection->project_id)->exists(),
            403,
        );

        $inspection->load([
            'category:id,name',
            'group:id,name',
            'photos' => fn ($q) => $q->orderBy('sort_order'),
            'statusLogs' => fn ($q) => $q->with('changedBy:id,name')->latest('id'),
            'activityLogs' => fn ($q) => $q->with('actor:id,name')->latest('id'),
            'memos' => fn ($q) => $q->with('aspects:id,name')->orderByDesc('id'),
        ]);

        return Inertia::render('findings/show', [
            'inspection' => [
                'id' => $inspection->id,
                'document_number' => $inspection->document_number,
                'status' => $inspection->status->value,
                'inspector_name' => $inspection->inspector_name,
                'inspector_position' => $inspection->inspector_position,
                'inspected_at' => $inspection->inspected_at->toISOString(),
                'work_name' => $inspection->work_name,
                'work_area' => $inspection->work_area,
                'description' => $inspection->description,
                'follow_up' => $inspection->follow_up,
                'created_at' => $inspection->created_at->toISOString(),
                'category' => $inspection->category
                    ? ['id' => $inspection->category->id, 'name' => $inspection->category->name]
                    : null,
                'group' => $inspection->group
                    ? ['id' => $inspection->group->id, 'name' => $inspection->group->name]
                    : null,
                'photos' => $inspection->photos->map(fn (InspectionPhoto $p) => [
                    'id' => $p->id,
                    'type' => $p->type->value,
                    'url' => route('findings.photo', $p->id),
                    'original_name' => $p->original_name,
                    'caption' => $p->caption,
                    'sort_order' => $p->sort_order,
                ]),
                'status_logs' => $inspection->statusLogs->map(fn (InspectionStatusLog $l) => [
                    'id' => $l->id,
                    'from_status' => $l->from_status,
                    'to_status' => $l->to_status,
                    'note' => $l->note,
                    'changed_by' => $l->changedBy?->name,
                    'created_at' => $l->created_at->toISOString(),
                ]),
                'activity_logs' => $inspection->activityLogs->map(fn ($log) => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'changes' => $log->changes,
                    'actor_name' => $log->actor?->name,
                    'created_at' => $log->created_at->toISOString(),
                ]),
            ],
            'groups' => app(InspectionGroupService::class)
                ->groupsFor($user, $inspection->project)
                ->map(fn ($group) => ['id' => $group->id, 'name' => $group->name]),
            'memos' => $inspection->memos->map(fn (Memo $memo) => [
                'id' => $memo->id,
                'document_number' => $memo->document_number,
                'status' => $memo->status?->value,
                'deadline_at' => $memo->deadlineAt()?->toDateString(),
                'aspects' => $memo->aspects
                    ->map(fn ($aspect) => ['id' => $aspect->id, 'name' => $aspect->name])
                    ->values()
                    ->all(),
            ]),
            'can_create_memo' => $inspection->status === InspectionStatus::Open
                && Gate::allows('create', Memo::class)
                && Gate::allows('update', $inspection),
            'can_move_group' => Gate::allows('moveGroup', $inspection),
            'can_close_inspection' => Gate::allows('close', $inspection)
                && app(MemoService::class)->allMemosClosed($inspection),
            'can_reopen' => Gate::allows('reopen', $inspection),
            'pdf_url' => route('findings.pdf', $inspection),
        ]);
    }

    private function pdfFileName(Inspection $inspection, int $version): string
    {
        $number = str_replace(['/', '\\', ' '], '-', $inspection->document_number);

        return "SIR-{$number}-v{$version}.pdf";
    }

    /**
     * Sajikan file foto dari disk lokal (tidak bisa diakses langsung via URL publik).
     */
    public function photo(Request $request, InspectionPhoto $photo): StreamedResponse
    {
        $user = $request->user();

        // Load relasi inspection untuk cek project_id
        $photo->loadMissing('inspection');

        abort_unless(
            $user->projects()->where('projects.id', $photo->inspection->project_id)->exists(),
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
}
