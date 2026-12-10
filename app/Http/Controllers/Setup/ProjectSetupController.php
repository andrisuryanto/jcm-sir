<?php

namespace App\Http\Controllers\Setup;

use App\Actions\ActivateProjectAction;
use App\Actions\AddProjectMemberAction;
use App\Actions\RemoveProjectMemberAction;
use App\Actions\ResetPasswordAction;
use App\Actions\UpdateProjectMemberAction;
use App\Enums\DocumentType;
use App\Enums\ProjectRole;
use App\Exceptions\MemberConfirmationRequired;
use App\Http\Controllers\Controller;
use App\Http\Requests\AddProjectMemberRequest;
use App\Http\Requests\UpdateApprovalSettingRequest;
use App\Http\Requests\UpdateProjectCategoriesRequest;
use App\Http\Requests\UpdateProjectMemberRequest;
use App\Http\Requests\UpdateProjectNumberFormatRequest;
use App\Http\Requests\UpdateProjectWorkMasterRequest;
use App\Models\InspectionGroup;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkArea;
use App\Models\WorkPackage;
use App\Services\ActiveProjectService;
use App\Services\DocumentNumberService;
use App\Services\PendingTemporaryPasswordService;
use App\Services\ProjectSetupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProjectSetupController extends Controller
{
    private const SETTINGS_TABS = [
        'personnel' => 1,
        'groups' => 7,
        'categories' => 2,
        'work' => 5,
        'format' => 3,
        'approval' => 6,
    ];

    private const WORK_MASTER_MESSAGES = [
        'updated' => 'Master pekerjaan berhasil disimpan.',
        'package_created' => 'Paket pekerjaan berhasil ditambahkan.',
        'package_updated' => 'Paket pekerjaan berhasil diperbarui.',
        'package_activated' => 'Paket pekerjaan berhasil diaktifkan.',
        'package_deactivated' => 'Paket pekerjaan berhasil dinonaktifkan.',
        'area_created' => 'Area pekerjaan berhasil ditambahkan.',
        'area_updated' => 'Area pekerjaan berhasil diperbarui.',
        'area_activated' => 'Area pekerjaan berhasil diaktifkan.',
        'area_deactivated' => 'Area pekerjaan berhasil dinonaktifkan.',
        'areas_imported' => 'Area pekerjaan berhasil ditambahkan.',
    ];

    public function show(
        Request $request,
        Project $project,
        ProjectSetupService $setup,
        DocumentNumberService $numbers,
    ): Response {
        Gate::authorize('setup', $project);

        return $this->renderSetup($request, $project, $setup, $numbers, 'wizard');
    }

    public function edit(
        Request $request,
        Project $project,
        ProjectSetupService $setup,
        DocumentNumberService $numbers,
    ): Response {
        Gate::authorize('manageConfiguration', $project);

        return $this->renderSetup($request, $project, $setup, $numbers, 'manage');
    }

    public function settings(Request $request, ActiveProjectService $activeProjects): RedirectResponse
    {
        $project = $activeProjects->current($request->user());
        abort_unless($project !== null, 404);

        Gate::authorize('manageConfiguration', $project);

        return redirect()->route('projects.setup.edit', $project);
    }

    private function renderSetup(
        Request $request,
        Project $project,
        ProjectSetupService $setup,
        DocumentNumberService $numbers,
        string $mode,
    ): Response {
        $stepRules = $setup->stepRules($project);
        $blockedStep = collect($stepRules)->search(
            fn (array $rule, int $id): bool => $id < 4 && ! $rule['canContinue'],
        );
        $maxStep = $blockedStep === false ? 4 : (int) $blockedStep;
        $step = min(max(1, (int) $request->query('step', '1')), $maxStep);
        $tab = $this->resolveSettingsTab($request);

        if ($mode === 'manage') {
            $step = self::SETTINGS_TABS[$tab];
        }

        $project->load('users');
        $approvalSetting = $project->approvalSettings()
            ->where('document_type', DocumentType::Memo)
            ->first();
        $groups = $project->inspectionGroups()
            ->with('users:id')
            ->withCount('inspections')
            ->get();

        return Inertia::render($mode === 'manage' ? 'setup/settings' : 'setup/wizard', [
            'project' => [
                'id' => $project->id,
                'code' => $project->code,
                'name' => $project->name,
                'status' => $project->status->value,
                'number_format' => $project->number_format,
                'memo_number_format' => $project->memo_number_format,
                'settings' => $project->settings,
            ],
            'step' => $step,
            'tab' => $tab,
            'mode' => $mode,
            'checklist' => $setup->checklist($project),
            'stepRules' => $stepRules,
            'members' => $project->users->map(fn (User $user) => [
                'id' => $user->id,
                'nrp' => $user->nrp,
                'name' => $user->name,
                'role' => $user->pivot->role->value,
                'position_title' => $user->pivot->position_title,
                'job_title_level' => $user->job_title_level,
                'leadership_role' => $user->leadership_role?->value,
                'last_login_at' => $user->last_login_at?->format('d M Y H:i'),
            ])->all(),
            'groups' => $groups->map(fn (InspectionGroup $group) => [
                'id' => $group->id,
                'project_id' => $group->project_id,
                'name' => $group->name,
                'description' => $group->description,
                'is_default' => $group->is_default,
                'is_active' => $group->is_active,
                'inspections_count' => (int) $group->inspections_count,
            ])->all(),
            'group_members' => $groups->flatMap(fn (InspectionGroup $group) => $group->users
                ->map(fn (User $user) => [
                    'group_id' => $group->id,
                    'user_id' => (int) $user->id,
                ]))->all(),
            'categories' => $project->categories()
                ->orderBy('sort_order')->get(['id', 'name', 'sort_order', 'is_active'])->all(),
            'aspects' => $project->aspects()
                ->orderBy('sort_order')->get(['id', 'name', 'sort_order', 'is_active'])->all(),
            'work_packages' => $project->workPackages()
                ->orderBy('sort_order')
                ->get(['id', 'name', 'contractor', 'attention_to', 'sort_order', 'is_active'])
                ->all(),
            'work_areas' => $project->workAreas()
                ->orderBy('sort_order')->get(['id', 'name', 'sort_order', 'is_active'])->all(),
            'previews' => [
                'inspection' => $numbers->preview($project, 'inspection'),
                'memo' => $numbers->preview($project, 'memo'),
            ],
            'approval_settings' => [
                'document_type' => DocumentType::Memo->value,
                'is_required' => (bool) ($approvalSetting?->is_required ?? true),
                'approver_role' => ($approvalSetting?->approver_role ?? ProjectRole::ProjectHead)->value,
                'approval_ready' => $setup->approvalReady($project),
            ],
            'eligible_approvers' => $setup->eligibleApprovers($project)->map(fn (User $user) => [
                'id' => $user->id,
                'nrp' => $user->nrp,
                'name' => $user->name,
                'position_title' => $user->position_title,
                'job_title_level' => $user->job_title_level,
                'leadership_role' => $user->leadership_role?->value,
            ])->all(),
        ]);
    }

    private function resolveSettingsTab(Request $request): string
    {
        $tab = $request->query('tab');

        if (is_string($tab) && array_key_exists($tab, self::SETTINGS_TABS)) {
            return $tab;
        }

        return $this->tabForStep((int) $request->query('step', '1'));
    }

    private function tabForStep(int $step): string
    {
        return match ($step) {
            2 => 'categories',
            3 => 'format',
            5 => 'work',
            6 => 'approval',
            7 => 'groups',
            default => 'personnel',
        };
    }

    private function redirectAfterSave(Request $request, Project $project, int $step, string $message): RedirectResponse
    {
        if ($request->input('mode') === 'manage') {
            return redirect()->route('projects.setup.edit', [
                'project' => $project,
                'tab' => $this->tabForStep($step),
            ])->with('success', $message);
        }

        return redirect()->route('setup.show', ['project' => $project, 'step' => $step])
            ->with('success', $message);
    }

    public function storeMember(
        AddProjectMemberRequest $request,
        Project $project,
        AddProjectMemberAction $action,
        PendingTemporaryPasswordService $pendingPasswords,
    ): RedirectResponse {
        try {
            $result = $action->execute($request->user(), $project, $request->validated());
        } catch (MemberConfirmationRequired $exception) {
            return back()->withInput()->with('member_confirmation', $exception->payload);
        }

        if ($result['temporary_password'] !== null) {
            $pendingPasswords->add($project, $result['user'], $result['temporary_password']);
        }

        return $this->redirectAfterSave(
            $request,
            $project,
            1,
            'Personel berhasil ditambahkan. Password sementara tersedia di daftar personel.',
        );
    }

    public function clearTemporaryPasswords(
        Request $request,
        Project $project,
        PendingTemporaryPasswordService $pendingPasswords,
    ): RedirectResponse {
        Gate::authorize('manageMembers', $project);
        $pendingPasswords->clear($project);

        return back()->with('success', 'Password sementara disembunyikan.');
    }

    public function showMember(Project $project, User $user): Response
    {
        Gate::authorize('manageMembers', $project);

        $membership = $project->users()->whereKey($user->getKey())->first();

        abort_unless($membership !== null, 404);

        return Inertia::render('setup/members/show', [
            'project' => [
                'id' => $project->id,
                'code' => $project->code,
                'name' => $project->name,
            ],
            'member' => [
                'id' => $user->id,
                'nrp' => $user->nrp,
                'name' => $user->name,
                'email' => $user->email,
                'position_title' => $membership->pivot->position_title,
                'job_title_level' => $user->job_title_level,
                'leadership_role' => $user->leadership_role?->value,
                'project_role' => $membership->pivot->role->value,
                'last_login_at' => $user->last_login_at?->format('d M Y H:i'),
                'is_active' => $user->is_active,
                'must_change_password' => $user->must_change_password,
            ],
        ]);
    }

    public function updateMember(
        UpdateProjectMemberRequest $request,
        Project $project,
        User $user,
        UpdateProjectMemberAction $action,
    ): RedirectResponse {
        $action->execute($request->user(), $project, $user, $request->validated());

        return back()->with('success', 'Data personel berhasil diperbarui.');
    }

    public function removeMember(
        Request $request,
        Project $project,
        User $user,
        RemoveProjectMemberAction $action,
    ): RedirectResponse {
        Gate::authorize('manageMembers', $project);
        $action->execute($request->user(), $project, $user);

        return back()->with('success', 'Personel dikeluarkan dari proyek.');
    }

    public function resetPassword(
        Request $request,
        Project $project,
        User $user,
        ResetPasswordAction $action,
    ): RedirectResponse {
        Gate::authorize('resetPassword', $user);

        $temporaryPassword = $action->execute($request->user(), $user, $project);
        $request->session()->flash('temporary_password', $temporaryPassword);
        $request->session()->flash('temporary_password_redirect', route('projects.setup.edit', [
            'project' => $project,
            'tab' => 'personnel',
        ]));

        return redirect()->route('auth.temporary-password')
            ->with('success', 'Password sementara berhasil dibuat.');
    }

    public function updateCategories(
        UpdateProjectCategoriesRequest $request,
        Project $project,
        ProjectSetupService $setup,
    ): RedirectResponse {
        $data = $request->validated();
        $setup->syncCategories($project, $data['categories'] ?? []);
        $setup->syncAspects($project, $data['aspects'] ?? []);

        $step = $request->input('mode') === 'manage' ? 2 : 3;

        return $this->redirectAfterSave($request, $project, $step, 'Kategori dan aspek berhasil disimpan.');
    }

    public function updateWorkMaster(
        UpdateProjectWorkMasterRequest $request,
        Project $project,
        ProjectSetupService $setup,
    ): RedirectResponse {
        $data = $request->validated();
        $setup->syncWorkPackages($project, $data['work_packages'] ?? []);
        $setup->syncWorkAreas($project, $data['work_areas'] ?? []);

        $action = $data['action'] ?? 'updated';

        return $this->redirectAfterSave(
            $request,
            $project,
            5,
            self::WORK_MASTER_MESSAGES[$action] ?? self::WORK_MASTER_MESSAGES['updated'],
        );
    }

    public function destroyWorkPackage(
        Project $project,
        WorkPackage $workPackage,
    ): RedirectResponse {
        Gate::authorize('manageConfiguration', $project);
        abort_if($workPackage->project_id !== $project->id, 404);

        if ($workPackage->inspections()->exists() || $workPackage->memos()->exists()) {
            return back()->with('error', 'Paket pekerjaan tidak dapat dihapus karena sudah digunakan pada SIR/memo. Nonaktifkan saja.');
        }

        $workPackage->delete();

        return back()->with('success', 'Paket pekerjaan berhasil dihapus.');
    }

    public function destroyWorkArea(
        Project $project,
        WorkArea $workArea,
    ): RedirectResponse {
        Gate::authorize('manageConfiguration', $project);
        abort_if($workArea->project_id !== $project->id, 404);

        if ($workArea->inspections()->exists()) {
            return back()->with('error', 'Area pekerjaan tidak dapat dihapus karena sudah digunakan pada SIR. Nonaktifkan saja.');
        }

        $workArea->delete();

        return back()->with('success', 'Area pekerjaan berhasil dihapus.');
    }

    public function updateNumberFormat(
        UpdateProjectNumberFormatRequest $request,
        Project $project,
    ): RedirectResponse {
        $data = $request->validated();
        $settings = [
            'report_title' => $data['settings']['report_title'] ?? $project->settings['report_title'] ?? null,
            'logo' => $project->settings['logo'] ?? null,
        ];

        if ($request->hasFile('settings.logo')) {
            $settings['logo'] = $request->file('settings.logo')
                ->store('project-logos/'.$project->code, 'local');
        }

        $project->update([
            'number_format' => $data['number_format'],
            'memo_number_format' => $data['memo_number_format'],
            'settings' => $settings,
        ]);

        $step = $request->input('mode') === 'manage' ? 3 : 4;

        return $this->redirectAfterSave($request, $project, $step, 'Format nomor dan kop laporan berhasil disimpan.');
    }

    public function updateApproval(
        UpdateApprovalSettingRequest $request,
        Project $project,
    ): RedirectResponse {
        $setting = $project->approvalSettings()->firstOrCreate(
            ['document_type' => DocumentType::Memo],
            [
                'is_required' => false,
                'approver_role' => ProjectRole::ProjectHead,
            ],
        );

        $setting->update($request->validated());

        return $this->redirectAfterSave($request, $project, 6, 'Pengaturan persetujuan berhasil disimpan.');
    }

    public function activate(
        Request $request,
        Project $project,
        ActivateProjectAction $action,
    ): RedirectResponse {
        Gate::authorize('activate', $project);
        $action->execute($project);

        return redirect()->route('home')->with('success', 'Proyek aktif dan siap digunakan.');
    }
}
