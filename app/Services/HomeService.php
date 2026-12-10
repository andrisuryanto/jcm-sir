<?php

namespace App\Services;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStatus;
use App\Enums\InspectionStatus;
use App\Enums\MemoStatus;
use App\Enums\NotificationEvent;
use App\Enums\ProjectRole;
use App\Models\Approval;
use App\Models\Inspection;
use App\Models\InspectionCategory;
use App\Models\Memo;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class HomeService
{
    public function __construct(
        private readonly NotificationViewService $notifications,
        private readonly ProjectSetupService $setup,
        private readonly InspectionGroupService $groups,
        private readonly ApprovalService $approvals,
    ) {}

    /** @param array<string, mixed> $rawFilters
     * @return array<string, mixed>
     */
    public function data(User $user, Project $project, array $rawFilters = []): array
    {
        $filters = $this->filters($user, $project, $rawFilters);
        $role = $user->projectRoleFor($project)?->value ?? 'viewer';
        $attention = $this->attention($user, $project, $filters, $role);

        return [
            'attention' => $attention['legacy'],
            'attention_groups' => $attention['groups'],
            'kpis' => $this->kpis($user, $project, $filters, $role),
            'analysis' => [
                'sir' => $this->sirAnalysis($project, $filters),
                'memo' => $this->memoAnalysis($user, $project, $filters, $role),
                'project' => $this->projectAnalysis($project, $role),
            ],
            'meta' => [
                'generated_at' => now()->toISOString(),
                'filters' => [
                    'period' => $filters['period'],
                    'group_scope' => $filters['group_scope'],
                    'group_id' => $filters['group_id'] === null ? '' : (string) $filters['group_id'],
                    'category_id' => $filters['category_id'] === null ? '' : (string) $filters['category_id'],
                    'aging' => $filters['aging'],
                ],
                'options' => [
                    'periods' => [
                        ['value' => 'all', 'label' => 'Semua'],
                        ['value' => '7d', 'label' => '7 hari'],
                        ['value' => '30d', 'label' => '30 hari'],
                        ['value' => 'month', 'label' => 'Bulan ini'],
                    ],
                    'groups' => $this->groups->groupsFor($user, $project)
                        ->map(fn ($group): array => ['id' => $group->id, 'name' => $group->name])
                        ->values()
                        ->all(),
                    'categories' => $project->categories()
                        ->orderBy('sort_order')
                        ->orderBy('name')
                        ->get(['id', 'name'])
                        ->map(fn (InspectionCategory $category): array => [
                            'id' => $category->id,
                            'name' => $category->name,
                        ])
                        ->all(),
                    'aging' => [
                        ['value' => 'all', 'label' => 'Semua umur'],
                        ['value' => 'lt7', 'label' => '< 7 hari'],
                        ['value' => '7to13', 'label' => '7–13 hari'],
                        ['value' => 'gte14', 'label' => '≥ 14 hari'],
                    ],
                ],
                'role' => $role,
                'tabs' => $this->tabsFor($role),
                'my_groups' => $project->inspectionGroups()
                    ->where('is_active', true)
                    ->whereHas('users', fn (Builder $query) => $query->where('users.id', $user->id))
                    ->orderBy('name')
                    ->get(['id', 'name'])
                    ->map(fn ($group): array => ['id' => $group->id, 'name' => $group->name])
                    ->values()
                    ->all(),
                'closing_rate_definition' => 'SIR yang ditutup dibagi SIR yang dibuat pada periode terpilih.',
            ],
        ];
    }

    /** @param array<string, mixed> $rawFilters @return array<string, mixed> */
    public function sirReport(User $user, Project $project, array $rawFilters = []): array
    {
        $filters = $this->filters($user, $project, $rawFilters);

        return [
            'filters' => [
                'period' => $filters['period'],
                'group_scope' => $filters['group_scope'],
                'group_name' => $filters['group_id'] === null
                    ? null
                    : $project->inspectionGroups()->whereKey($filters['group_id'])->value('name'),
                'category_name' => $filters['category_id'] === null
                    ? null
                    : $project->categories()->whereKey($filters['category_id'])->value('name'),
                'aging' => $filters['aging'],
            ],
            'sir' => $this->sirAnalysis($project, $filters),
        ];
    }

    /** @param array<string, mixed> $raw
     * @return array<string, mixed>
     */
    private function filters(User $user, Project $project, array $raw): array
    {
        $role = $user->projectRoleFor($project);
        $defaultScope = $role === ProjectRole::Inspector ? 'mine' : 'all';
        $rawPeriod = (string) ($raw['period'] ?? 'all');
        $period = in_array($rawPeriod, ['all', '7d', '30d', 'month'], true) ? $rawPeriod : 'all';
        $rawGroupScope = (string) ($raw['group_scope'] ?? $defaultScope);
        $groupScope = in_array($rawGroupScope, ['mine', 'all'], true) ? $rawGroupScope : $defaultScope;
        $rawAging = (string) ($raw['aging'] ?? 'all');
        $aging = in_array($rawAging, ['all', 'lt7', '7to13', 'gte14'], true) ? $rawAging : 'all';

        $visibleGroups = $this->groups->groupsFor($user, $project);
        $groupId = $this->validId($raw['group_id'] ?? null, $visibleGroups->pluck('id'));
        $categoryId = $this->validId(
            $raw['category_id'] ?? null,
            $project->categories()->pluck('id'),
        );

        return [
            'period' => $period,
            'period_start' => match ($period) {
                '7d' => now()->subDays(6)->startOfDay()->toDateTimeString(),
                '30d' => now()->subDays(29)->startOfDay()->toDateTimeString(),
                'month' => now()->startOfMonth()->toDateTimeString(),
                default => null,
            },
            'group_scope' => $groupScope,
            'group_id' => $groupId,
            'visible_group_ids' => $visibleGroups->pluck('id')->all(),
            'category_id' => $categoryId,
            'aging' => $aging,
        ];
    }

    /** @param mixed $value @param Collection<int, mixed> $allowed
     */
    private function validId(mixed $value, Collection $allowed): ?int
    {
        if (! is_numeric($value)) {
            return null;
        }

        $id = (int) $value;

        return $allowed->contains($id) ? $id : null;
    }

    /** @param array<string, mixed> $filters */
    private function inspectionQuery(Project $project, array $filters): Builder
    {
        return Inspection::query()
            ->forProject($project->id)
            ->when($filters['period_start'] !== null, fn (Builder $query) => $query
                ->where('created_at', '>=', $filters['period_start']))
            ->when($filters['category_id'] !== null, fn (Builder $query) => $query
                ->where('category_id', $filters['category_id']))
            ->when($filters['group_id'] !== null, fn (Builder $query) => $query
                ->where('group_id', $filters['group_id']))
            ->when(
                $filters['group_scope'] === 'mine' && $filters['group_id'] === null,
                fn (Builder $query) => $query->whereIn('group_id', $filters['visible_group_ids']),
            )
            ->when($filters['aging'] !== 'all', fn (Builder $query) => $this->applyAging($query, $filters['aging']));
    }

    private function applyAging(Builder $query, string $aging): Builder
    {
        return match ($aging) {
            'lt7' => $query->where('inspected_at', '>=', now()->subDays(7)),
            '7to13' => $query
                ->where('inspected_at', '<', now()->subDays(7))
                ->where('inspected_at', '>=', now()->subDays(14)),
            'gte14' => $query->where('inspected_at', '<', now()->subDays(14)),
            default => $query,
        };
    }

    /** @param array<string, mixed> $filters */
    private function memoQuery(Project $project, array $filters): Builder
    {
        return Memo::query()
            ->forProject($project->id)
            ->when($filters['period_start'] !== null, fn (Builder $query) => $query
                ->where('created_at', '>=', $filters['period_start']))
            ->when($filters['category_id'] !== null, fn (Builder $query) => $query
                ->whereHas('inspection', fn (Builder $inner) => $inner
                    ->where('category_id', $filters['category_id'])))
            ->when($filters['group_id'] !== null, fn (Builder $query) => $query
                ->whereHas('inspection', fn (Builder $inner) => $inner
                    ->where('group_id', $filters['group_id'])))
            ->when(
                $filters['group_scope'] === 'mine' && $filters['group_id'] === null,
                fn (Builder $query) => $query->whereHas('inspection', fn (Builder $inner) => $inner
                    ->whereIn('group_id', $filters['visible_group_ids'])),
            );
    }

    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    private function attention(User $user, Project $project, array $filters, string $role): array
    {
        $overdue = $this->memoQuery($project, $filters)
            ->overdue()
            ->orderByDesc('issued_at')
            ->limit(5)
            ->get();

        $dueSoon = $this->memoQuery($project, $filters)
            ->dueSoon()
            ->orderBy('issued_at')
            ->limit(5)
            ->get();

        $excludedFromReceipt = $overdue->pluck('id')->merge($dueSoon->pluck('id'));

        $receipt = $this->memoQuery($project, $filters)
            ->open()
            ->whereNull('received_at')
            ->whereNotIn('id', $excludedFromReceipt)
            ->where(function (Builder $query): void {
                $query->where('issued_at', '<=', now()->subDay()->toDateString())
                    ->orWhere(function (Builder $inner): void {
                        $inner->whereNull('issued_at')
                            ->where('created_at', '<=', now()->subDay());
                    });
            })
            ->orderByDesc('issued_at')
            ->limit(5)
            ->get();

        $pending = $project->approvals()
            ->where('status', ApprovalDecision::Pending->value)
            ->with(['approvable', 'submitter:id,name'])
            ->latest('submitted_at')
            ->get()
            ->filter(fn (Approval $approval): bool => $approval->approvable instanceof Memo
                && $this->approvals->canApprove($user, $approval->approvable))
            ->take(5)
            ->map(function (Approval $approval): array {
                $memo = $approval->approvable;
                $document = $memo instanceof Memo
                    ? ($memo->document_number ?? 'Memo #'.$memo->getKey())
                    : 'Memo';

                return [
                    'id' => 'approval-'.$approval->getKey(),
                    'kind' => 'pending',
                    'title' => $document,
                    'body' => $approval->submitter?->name
                        ? 'Diajukan oleh '.$approval->submitter->name.'; menunggu keputusan Anda.'
                        : 'Pengajuan ini menunggu keputusan Anda.',
                    'document_number' => $memo instanceof Memo ? $memo->document_number : null,
                    'route' => [
                        'name' => 'approvals.show',
                        'parameters' => ['approval' => $approval->getKey()],
                    ],
                ];
            })
            ->values()
            ->all();
        $reopened = array_map(
            fn (array $item): array => $this->notificationItem($item, 'reopened'),
            $this->notifications->unreadForEvent($user, $project->id, NotificationEvent::InspectionReopened),
        );

        $legacy = [
            'overdue' => $overdue->map(fn (Memo $memo): array => $this->memoItem($memo, 'overdue'))->all(),
            'due_soon' => $dueSoon->map(fn (Memo $memo): array => $this->memoItem($memo, 'due_soon'))->all(),
            'receipt' => $receipt->map(fn (Memo $memo): array => $this->memoItem($memo, 'receipt'))->all(),
            'pending' => $role === 'project_head' ? $pending : [],
            'reopened' => $reopened,
        ];

        $aging = $this->inspectionQuery($project, $filters)
            ->where('status', InspectionStatus::Open->value)
            ->where('inspected_at', '<', now()->subDays(14))
            ->orderBy('inspected_at')
            ->limit(5)
            ->get();

        $groups = [];

        if (in_array($role, ['inspector', 'coordinator'], true)) {
            $groups = [
                $this->attentionGroup('T-I1', 'Memo saya ditolak', 'rejected', $this->memoAttention(
                    $this->memoQuery($project, $filters)
                        ->where('created_by', $user->id)
                        ->where('approval_status', ApprovalStatus::Rejected->value)
                        ->orderByDesc('updated_at')
                        ->limit(5)
                        ->get(),
                    'rejected',
                    'Memo ditolak dan perlu direvisi.',
                )),
                $this->attentionGroup('T-I2', 'Draft memo saya', 'draft', $this->memoAttention(
                    $this->memoQuery($project, $filters)
                        ->where('created_by', $user->id)
                        ->where('approval_status', ApprovalStatus::Draft->value)
                        ->orderByDesc('updated_at')
                        ->limit(5)
                        ->get(),
                    'draft',
                    'Draft belum diajukan untuk persetujuan.',
                )),
                $this->attentionGroup('T-I3', 'SIR tim dibuka kembali', 'reopened', $reopened),
                $this->attentionGroup('T-I4', 'Memo segera jatuh tempo', 'due_soon', $legacy['due_soon']),
                $this->attentionGroup('T-I5', 'Memo terlambat', 'overdue', $legacy['overdue']),
                $this->attentionGroup('T-I6', 'SIR open lebih dari 14 hari', 'aging', $this->inspectionAttention(
                    $this->inspectionQuery($project, $filters)
                        ->where('status', InspectionStatus::Open->value)
                        ->where('inspected_at', '<', now()->subDays(14))
                        ->orderBy('inspected_at')
                        ->limit(5)
                        ->get(),
                )),
            ];
        } elseif (in_array($role, ['project_head', 'viewer'], true)) {
            $groups = [
                $this->attentionGroup('T-C1', 'Pengajuan menunggu keputusan', 'pending', $role === 'project_head' ? $pending : []),
                $this->attentionGroup('T-C2', 'Memo segera jatuh tempo', 'due_soon', $legacy['due_soon']),
                $this->attentionGroup('T-C3', 'Memo terlambat', 'overdue', $legacy['overdue']),
                $this->attentionGroup('T-C4', 'SIR open lebih dari 14 hari', 'aging', $this->inspectionAttention(
                    $this->inspectionQuery($project, $filters)
                        ->where('status', InspectionStatus::Open->value)
                        ->where('inspected_at', '<', now()->subDays(14))
                        ->orderBy('inspected_at')
                        ->limit(5)
                        ->get(),
                )),
            ];
        } elseif ($role === 'project_admin') {
            $groups = $this->adminAttention($user, $project, $legacy['due_soon'], $legacy['overdue'], $aging);
        }

        return ['legacy' => $legacy, 'groups' => $groups];
    }

    /** @param array<int, array<string, mixed>> $items
     * @return array<string, mixed>
     */
    private function attentionGroup(string $id, string $label, string $kind, array $items): array
    {
        return [
            'id' => $id,
            'label' => $label,
            'kind' => $kind,
            'items' => array_values($items),
        ];
    }

    /** @param Collection<int, Memo> $memos @return array<int, array<string, mixed>> */
    private function memoAttention(Collection $memos, string $kind, string $body): array
    {
        return $memos->map(fn (Memo $memo): array => [
            'id' => (string) $memo->getKey(),
            'kind' => $kind,
            'title' => $memo->document_number ?? 'Memo #'.$memo->getKey(),
            'body' => $body,
            'document_number' => $memo->document_number,
            'route' => [
                'name' => 'memos.show',
                'parameters' => ['memo' => $memo->getKey()],
            ],
        ])->all();
    }

    /** @param Collection<int, Inspection> $inspections @return array<int, array<string, mixed>> */
    private function inspectionAttention(Collection $inspections): array
    {
        return $inspections->map(fn (Inspection $inspection): array => [
            'id' => (string) $inspection->getKey(),
            'kind' => 'aging',
            'title' => $inspection->document_number,
            'body' => 'SIR sudah open lebih dari 14 hari.',
            'document_number' => $inspection->document_number,
            'route' => [
                'name' => 'findings.show',
                'parameters' => ['finding' => $inspection->getKey()],
            ],
        ])->all();
    }

    /** @param array<int, array<string, mixed>> $dueSoon
     * @param  array<int, array<string, mixed>>  $overdue
     * @param  Collection<int, Memo>  $aging
     * @return array<int, array<string, mixed>>
     */
    private function adminAttention(User $user, Project $project, array $dueSoon, array $overdue, Collection $aging): array
    {
        $items = [];

        foreach ($this->setup->checklist($project) as $check) {
            if ($check['passed']) {
                continue;
            }

            $items[] = [
                'id' => 'checklist-'.$check['key'],
                'kind' => 'setup',
                'title' => $check['label'],
                'body' => $check['detail'],
                'document_number' => null,
                'route' => [
                    'name' => 'setup.show',
                    'parameters' => [
                        'project' => $project->id,
                        'step' => match ($check['key']) {
                            'categories', 'aspects' => 2,
                            'number_format' => 3,
                            'memo_approver' => 4,
                            default => 1,
                        },
                    ],
                ],
            ];
        }

        $groups = [];
        foreach ($this->groups->groupsFor($user, $project) as $group) {
            $activeCreators = $group->users()
                ->where('users.is_active', true)
                ->get()
                ->filter(fn (User $member): bool => $member->projectRoleFor($project)?->canCreateDocument() === true)
                ->count();
            if ($activeCreators === 0) {
                $groups[] = [
                    'id' => 'group-'.$group->id,
                    'kind' => 'team',
                    'title' => "Tim {$group->name} belum punya pembuat aktif",
                    'body' => 'Tambahkan coordinator atau inspector aktif ke tim ini.',
                    'document_number' => null,
                    'route' => [
                        'name' => 'setup.show',
                        'parameters' => ['project' => $project->id, 'step' => 2],
                    ],
                ];
            }
        }

        $neverLoggedIn = $project->users()
            ->whereNull('users.last_login_at')
            ->orderBy('users.name')
            ->limit(5)
            ->get();
        $personnel = $neverLoggedIn->map(fn (User $member): array => [
            'id' => 'user-'.$member->id,
            'kind' => 'personnel',
            'title' => "{$member->name} belum pernah login",
            'body' => 'NRP '.$member->nrp,
            'document_number' => null,
            'route' => [
                'name' => 'setup.show',
                'parameters' => ['project' => $project->id, 'step' => 1],
            ],
        ])->all();

        $needsReview = $this->memoQuery($project, [
            'period' => 'all',
            'period_start' => null,
            'group_scope' => 'all',
            'group_id' => null,
            'visible_group_ids' => [],
            'category_id' => null,
            'aging' => 'all',
        ])
            ->where('work_name_needs_review', true)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(fn (Memo $memo): array => [
                'id' => 'review-'.$memo->getKey(),
                'kind' => 'quality',
                'title' => 'Nama pekerjaan memo perlu dirapikan',
                'body' => $memo->document_number ?? 'Memo #'.$memo->getKey(),
                'document_number' => $memo->document_number,
                'route' => [
                    'name' => 'memos.show',
                    'parameters' => ['memo' => $memo->getKey()],
                ],
            ])->all();

        return [
            $this->attentionGroup('T-A1', 'Checklist aktivasi', 'setup', $items),
            $this->attentionGroup('T-A2', 'Approver memo belum siap', 'setup', $this->setup->approvalReady($project) ? [] : [[
                'id' => 'approval-not-ready',
                'kind' => 'setup',
                'title' => 'Belum ada approver memo yang memenuhi syarat',
                'body' => 'Tunjuk project_head dengan level 3 dan peran approver.',
                'document_number' => null,
                'route' => [
                    'name' => 'setup.show',
                    'parameters' => ['project' => $project->id, 'step' => 4],
                ],
            ]]),
            $this->attentionGroup('T-A3', 'Tim belum siap', 'team', $groups),
            $this->attentionGroup('T-A4', 'Personel belum login', 'personnel', $personnel),
            $this->attentionGroup('T-A5', 'Master teks bebas', 'quality', $needsReview),
            $this->attentionGroup('T-A6', 'Memo segera jatuh tempo', 'due_soon', $dueSoon),
            $this->attentionGroup('T-A7', 'Memo terlambat', 'overdue', $overdue),
            $this->attentionGroup('T-A8', 'SIR open lebih dari 14 hari', 'aging', $this->inspectionAttention($aging)),
        ];
    }

    /** @param array<string, mixed> $item @return array<string, mixed> */
    private function notificationItem(array $item, string $kind): array
    {
        return [
            'id' => $item['id'],
            'kind' => $kind,
            'title' => $kind === 'pending'
                ? 'Pengajuan menunggu keputusan'
                : 'SIR dibuka kembali',
            'body' => $item['body'],
            'document_number' => $item['document_number'],
            'route' => $item['route'],
            'notification' => $item,
        ];
    }

    /** @return array<string, mixed> */
    private function memoItem(Memo $memo, string $kind): array
    {
        $days = $memo->daysUntilDeadline();

        return [
            'id' => (string) $memo->getKey(),
            'kind' => $kind,
            'title' => match ($kind) {
                'overdue' => 'Memo terlambat',
                'due_soon' => 'Memo segera jatuh tempo',
                default => 'Tanda terima belum dikonfirmasi',
            },
            'body' => match ($kind) {
                'overdue' => 'Tenggat memo sudah terlewat.',
                'due_soon' => $days === 0
                    ? 'Tenggat memo hari ini.'
                    : 'Tenggat memo tinggal '.$days.' hari lagi.',
                default => 'Memo sudah diterbitkan satu hari lalu tetapi belum ditandai diterima.',
            },
            'document_number' => $memo->document_number ?? 'Memo #'.$memo->getKey(),
            'route' => [
                'name' => 'memos.show',
                'parameters' => ['memo' => $memo->getKey()],
            ],
        ];
    }

    /** @param array<string, mixed> $filters @return array<int, array<string, mixed>> */
    private function kpis(User $user, Project $project, array $filters, string $role): array
    {
        $inspections = $this->inspectionQuery($project, $filters)->get(['id', 'status']);
        $total = $inspections->count();
        $closed = $inspections->where('status', InspectionStatus::Closed->value)->count();
        $open = $total - $closed;
        $overdue = $this->memoQuery($project, $filters)->overdue()->count();
        $receipt = $this->memoQuery($project, $filters)
            ->open()
            ->whereNull('received_at')
            ->count();

        $sirParams = $this->drilldownParams($filters);
        $memoParams = $this->drilldownParams($filters);

        if (in_array($role, ['inspector', 'coordinator'], true)) {
            return [
                $this->kpi('M-01', 'Total SIR', $total, 'findings.index', $sirParams),
                $this->kpi('M-02', 'SIR open', $open, 'findings.index', [...$sirParams, 'status' => 'open']),
                $this->kpi('M-03', 'SIR closed', $closed, 'findings.index', [...$sirParams, 'status' => 'closed']),
                $this->kpi('M-04', 'Closing rate', $this->rate($closed, $total), 'findings.index', [...$sirParams, 'status' => 'closed'], '%'),
                $this->kpi('M-22', 'Memo terlambat', $overdue, 'memos.index', [...$memoParams, 'status' => 'overdue']),
                $this->kpi('M-29', 'Tanda terima', $receipt, 'memos.index', [...$memoParams, 'scope' => 'published', 'receipt' => 'pending']),
            ];
        }

        if ($role === 'project_admin') {
            $members = $project->users()->where('users.is_active', true)->count();
            $teams = $project->inspectionGroups()->where('is_active', true)->count();
            $setupComplete = collect($this->setup->checklist($project))
                ->filter(fn (array $item): bool => $item['passed'])
                ->count();
            $setupTotal = count($this->setup->checklist($project));

            return [
                $this->kpi('M-30', 'Personel aktif', $members, 'setup.show', ['project' => $project->id, 'step' => 1]),
                $this->kpi('M-32', 'Tim inspeksi', $teams, 'setup.show', ['project' => $project->id, 'step' => 2]),
                $this->kpi('M-02', 'SIR open', $open, 'findings.index', [...$sirParams, 'status' => 'open']),
                $this->kpi('M-04', 'Closing rate', $this->rate($closed, $total), 'findings.index', [...$sirParams, 'status' => 'closed'], '%'),
                $this->kpi('M-33', 'Setup lengkap', $setupComplete, 'setup.show', ['project' => $project->id, 'step' => 1], '/'.$setupTotal),
            ];
        }

        if ($role === 'project_head') {
            return [
                $this->kpi('M-01', 'Total SIR', $total, 'findings.index', $sirParams),
                $this->kpi('M-02', 'SIR open', $open, 'findings.index', [...$sirParams, 'status' => 'open']),
                $this->kpi('M-03', 'SIR closed', $closed, 'findings.index', [...$sirParams, 'status' => 'closed']),
                $this->kpi('M-04', 'Closing rate', $this->rate($closed, $total), 'findings.index', [...$sirParams, 'status' => 'closed'], '%'),
                $this->kpi('M-22', 'Memo terlambat', $overdue, 'memos.index', [...$memoParams, 'status' => 'overdue']),
                $this->kpi('M-25', 'Menunggu persetujuan', $this->approvals->pendingCount($project, $user), 'approvals.index', []),
            ];
        }

        return [
            $this->kpi('M-01', 'Total SIR', $total, 'findings.index', $sirParams),
            $this->kpi('M-02', 'SIR open', $open, 'findings.index', [...$sirParams, 'status' => 'open']),
            $this->kpi('M-03', 'SIR closed', $closed, 'findings.index', [...$sirParams, 'status' => 'closed']),
            $this->kpi('M-04', 'Closing rate', $this->rate($closed, $total), 'findings.index', [...$sirParams, 'status' => 'closed'], '%'),
            $this->kpi('M-22', 'Memo terlambat', $overdue, 'memos.index', [...$memoParams, 'status' => 'overdue']),
        ];
    }

    /** @param array<string, mixed> $filters @return array<string, mixed> */
    private function drilldownParams(array $filters): array
    {
        return [
            'period' => $filters['period'],
            'group_scope' => $filters['group_scope'],
            'group_id' => $filters['group_id'] === null ? '' : (string) $filters['group_id'],
            'category' => $filters['category_id'] === null ? '' : (string) $filters['category_id'],
            'aging' => $filters['aging'],
        ];
    }

    /** @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    private function kpi(
        string $id,
        string $label,
        float|int|null $value,
        string $routeName,
        array $params,
        string $suffix = '',
    ): array {
        if ($value === null) {
            $display = '-';
        } elseif (is_float($value)) {
            $display = number_format($value, 1, ',', '.').$suffix;
        } else {
            $display = (string) $value.$suffix;
        }

        return [
            'id' => $id,
            'label' => $label,
            'value' => $value,
            'display' => $display,
            'route' => ['name' => $routeName, 'parameters' => $params],
        ];
    }

    private function rate(int $numerator, int $denominator): ?float
    {
        if ($denominator === 0) {
            return null;
        }

        return round($numerator / $denominator * 100, 1);
    }

    /** @param array<string, mixed> $filters @return array<string, mixed> */
    private function sirAnalysis(Project $project, array $filters): array
    {
        $inspections = $this->inspectionQuery($project, $filters)
            ->with('workPackage:id,name,contractor')
            ->get([
                'id',
                'document_number',
                'category_id',
                'group_id',
                'status',
                'inspected_at',
                'closed_at',
                'work_area',
                'work_package_id',
                'created_at',
            ]);

        $total = $inspections->count();
        $closedCount = $inspections->where('status', InspectionStatus::Closed->value)->count();
        $summary = [
            'total' => $total,
            'closed' => $closedCount,
            'open' => $total - $closedCount,
            'closing_rate' => $this->rate($closedCount, $total),
        ];

        $categories = $inspections->groupBy(fn (Inspection $inspection): int => $inspection->category_id ?? 0)
            ->map(function (Collection $rows, int $key) use ($project, $inspections): array {
                $category = $key === 0
                    ? null
                    : $project->categories()->whereKey($key)->first();
                $total = $rows->count();
                $closed = $rows->where('status', InspectionStatus::Closed->value)->count();

                return [
                    'id' => $key,
                    'name' => $category?->name ?? 'Tanpa kategori',
                    'total' => $total,
                    'closed' => $closed,
                    'open' => $total - $closed,
                    'percent' => $this->rate($total, $inspections->count()),
                    'closing_rate' => $this->rate($closed, $total),
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();

        $weekly = $inspections
            ->groupBy(fn (Inspection $inspection): string => $inspection->created_at->copy()->startOfWeek()->format('Y-W'))
            ->map(function (Collection $rows, string $key): array {
                $first = $rows->first()->created_at->copy()->startOfWeek();

                return [
                    'key' => $key,
                    'label' => $first->translatedFormat('d M'),
                    'total' => $rows->count(),
                    'closed' => $rows->where('status', InspectionStatus::Closed->value)->count(),
                ];
            })
            ->sortBy('key')
            ->values()
            ->all();

        $open = $inspections->where('status', InspectionStatus::Open->value);
        $aging = [
            $this->agingBucket('< 7 hari', $open->filter(fn (Inspection $i): bool => $i->inspected_at !== null
                && $i->inspected_at->greaterThanOrEqualTo(now()->subDays(7)))->count(), 'lt7'),
            $this->agingBucket('7–13 hari', $open->filter(fn (Inspection $i): bool => $i->inspected_at !== null
                && $i->inspected_at->lessThan(now()->subDays(7))
                && $i->inspected_at->greaterThanOrEqualTo(now()->subDays(14)))->count(), '7to13'),
            $this->agingBucket('≥ 14 hari', $open->filter(fn (Inspection $i): bool => $i->inspected_at !== null
                && $i->inspected_at->lessThan(now()->subDays(14)))->count(), 'gte14'),
        ];

        $teams = $inspections->groupBy(fn (Inspection $inspection): int => $inspection->group_id ?? 0)
            ->map(function (Collection $rows, int $key) use ($project): array {
                $group = $key === 0 ? null : $project->inspectionGroups()->whereKey($key)->first();

                return [
                    'id' => $key,
                    'name' => $group?->name ?? 'Tanpa tim',
                    'total' => $rows->count(),
                    'open' => $rows->where('status', InspectionStatus::Open->value)->count(),
                    'closed' => $rows->where('status', InspectionStatus::Closed->value)->count(),
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();

        $areas = $inspections->groupBy(fn (Inspection $inspection): string => $inspection->work_area ?: 'Tanpa area')
            ->map(fn (Collection $rows, string $name): array => [
                'name' => $name,
                'total' => $rows->count(),
            ])
            ->sortByDesc('total')
            ->take(8)
            ->values()
            ->all();

        $packages = $inspections->groupBy(fn (Inspection $inspection): string => $inspection->workPackage?->name ?: 'Tanpa paket')
            ->map(fn (Collection $rows, string $name): array => [
                'name' => $name,
                'total' => $rows->count(),
            ])
            ->sortByDesc('total')
            ->take(8)
            ->values()
            ->all();

        $recent = $open
            ->sortBy(fn (Inspection $inspection): int => $inspection->inspected_at?->getTimestamp() ?? PHP_INT_MAX)
            ->take(5)
            ->map(fn (Inspection $inspection): array => [
                'id' => $inspection->id,
                'document_number' => $inspection->document_number,
                'status' => $inspection->status->value,
                'inspected_at' => $inspection->inspected_at?->toISOString(),
            ])
            ->values()
            ->all();

        return [
            'summary' => $summary,
            'categories' => $categories,
            'weekly' => $weekly,
            'aging' => $aging,
            'teams' => $teams,
            'areas' => $areas,
            'packages' => $packages,
            'recent' => $recent,
        ];
    }

    /** @return array<string, mixed> */
    private function agingBucket(string $label, int $count, string $value): array
    {
        return ['label' => $label, 'count' => $count, 'value' => $value];
    }

    /** @param array<string, mixed> $filters @return array<string, mixed> */
    private function memoAnalysis(User $user, Project $project, array $filters, string $role): array
    {
        $memos = $this->memoQuery($project, $filters)
            ->with(['workPackage:id,name,contractor', 'aspects:id,name'])
            ->get([
                'id',
                'project_id',
                'document_number',
                'status',
                'approval_status',
                'work_package_id',
                'addressee',
                'work_name',
                'created_by',
                'updated_by',
                'extra_data',
                'issued_at',
                'received_at',
                'deadline_days',
                'created_at',
            ]);

        $status = collect(['published', 'draft', 'overdue', 'pending', 'closed'])
            ->map(function (string $key) use ($memos): array {
                $count = match ($key) {
                    'published' => $memos->whereNotNull('document_number')->count(),
                    'draft' => $memos->where('approval_status', ApprovalStatus::Draft->value)->count(),
                    'overdue' => $memos->filter(fn (Memo $memo): bool => $memo->isOverdue())->count(),
                    'pending' => $memos->where('approval_status', ApprovalStatus::Pending->value)->count(),
                    'closed' => $memos->where('status', MemoStatus::Closed->value)->count(),
                };

                return ['key' => $key, 'count' => $count];
            })
            ->all();

        $mine = $memos->where('created_by', $user->id)
            ->groupBy(fn (Memo $memo): string => $memo->approval_status->value)
            ->map(fn (Collection $rows, string $key): array => [
                'status' => $key,
                'label' => ApprovalStatus::from($key)->label(),
                'count' => $rows->count(),
            ])
            ->values()
            ->all();

        $aspects = $memos
            ->flatMap(function (Memo $memo): array {
                if ($memo->aspects->isEmpty()) {
                    return [['id' => 0, 'name' => 'Tanpa aspek']];
                }

                return $memo->aspects
                    ->map(fn ($aspect): array => ['id' => $aspect->id, 'name' => $aspect->name])
                    ->all();
            })
            ->groupBy('id')
            ->map(fn (Collection $rows, int $key): array => [
                'id' => $key,
                'name' => $rows->first()['name'],
                'count' => $rows->count(),
            ])
            ->sortByDesc('count')
            ->values()
            ->all();

        $pendingApprovals = $role === 'project_head'
            ? $project->approvals()
                ->where('status', ApprovalDecision::Pending->value)
                ->with(['submitter:id,name', 'approvable'])
                ->latest('submitted_at')
                ->limit(5)
                ->get()
                ->filter(fn (Approval $approval): bool => $approval->approvable instanceof Memo
                    && $this->approvals->canApprove($user, $approval->approvable))
                ->values()
            : collect();

        $waitMinutes = $pendingApprovals
            ->map(fn (Approval $approval): int => max(0, (int) $approval->submitted_at->diffInMinutes(now())))
            ->all();

        $contractors = $role === 'project_head'
            ? $memos->groupBy(fn (Memo $memo): string => $memo->workPackage?->contractor ?: $memo->addressee)
                ->map(fn (Collection $rows, string $name): array => [
                    'name' => $name,
                    'count' => $rows->count(),
                ])
                ->sortByDesc('count')
                ->take(8)
                ->values()
                ->all()
            : [];

        $recent = $memos
            ->filter(function (Memo $memo) use ($user, $role): bool {
                if ($role === 'project_head') {
                    return $memo->status === MemoStatus::Open
                        && ! $memo->isOverdue()
                        && $memo->approval_status !== ApprovalStatus::Pending;
                }

                if ($role === 'project_admin') {
                    return $memo->status === MemoStatus::Open
                        || $memo->isOverdue()
                        || $memo->approval_status === ApprovalStatus::Pending;
                }

                return $memo->status === MemoStatus::Open
                    || $memo->isOverdue()
                    || ($memo->approval_status === ApprovalStatus::Pending
                        && $memo->created_by === $user->id);
            })
            ->sortBy(fn (Memo $memo): array => [
                $memo->isOverdue()
                    ? 0
                    : ($memo->approval_status === ApprovalStatus::Pending ? 1 : 2),
                $memo->deadlineAt()?->getTimestamp() ?? PHP_INT_MAX,
            ])
            ->take(5)
            ->map(fn (Memo $memo): array => [
                'id' => $memo->id,
                'document_number' => $memo->document_number ?? 'Memo #'.$memo->getKey(),
                'status' => $memo->status?->value,
                'approval_status' => $memo->approval_status->value,
                'is_overdue' => $memo->isOverdue(),
                'issued_at' => $memo->issued_at?->toDateString(),
                'deadline_days' => $memo->deadline_days,
            ])
            ->values()
            ->all();

        return [
            'status' => $status,
            'mine' => $mine,
            'aspects' => $aspects,
            'contractors' => $contractors,
            'recent' => $recent,
            'approval_queue' => [
                'pending' => $role === 'project_head'
                    ? $this->approvals->pendingCount($project, $user)
                    : 0,
                'average_minutes' => $waitMinutes === []
                    ? null
                    : round(array_sum($waitMinutes) / count($waitMinutes), 1),
                'items' => $pendingApprovals->map(fn (Approval $approval): array => [
                    'id' => $approval->id,
                    'document_type' => $approval->approvable_type,
                    'submitted_by' => $approval->submitter?->name,
                    'submitted_at' => $approval->submitted_at->toISOString(),
                ])->all(),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function projectAnalysis(Project $project, string $role): array
    {
        $members = $project->users()->withPivot('role')->get();
        $personnel = collect(ProjectRole::cases())
            ->map(fn (ProjectRole $projectRole): array => [
                'role' => $projectRole->value,
                'label' => $projectRole->label(),
                'count' => $members->filter(fn (User $member): bool => $member->pivot->role === $projectRole)->count(),
            ])
            ->all();

        $teams = $project->inspectionGroups()->with('users')->get()
            ->map(function ($group) use ($project): array {
                $creatorCount = $group->users
                    ->filter(fn (User $member): bool => $member->is_active
                        && $member->projectRoleFor($project)?->canCreateDocument() === true)
                    ->count();

                return [
                    'id' => $group->id,
                    'name' => $group->name,
                    'members' => $group->users->count(),
                    'creators' => $creatorCount,
                ];
            })
            ->all();

        return [
            'personnel_by_role' => $personnel,
            'never_logged_in' => (int) $project->users()->whereNull('users.last_login_at')->count(),
            'teams' => $teams,
            'setup' => $role === 'project_admin' ? $this->setup->checklist($project) : [],
            'approval_ready' => $this->setup->approvalReady($project),
        ];
    }

    /** @return array<int, string> */
    private function tabsFor(string $role): array
    {
        if ($role === 'project_admin') {
            return ['project', 'sir', 'memo'];
        }

        if (in_array($role, ['project_head', 'viewer'], true)) {
            return ['sir', 'memo'];
        }

        return ['sir', 'memo'];
    }
}
