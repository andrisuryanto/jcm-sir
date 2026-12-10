<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\ProjectActivationRequestController as AdminProjectActivationRequestController;
use App\Http\Controllers\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\InspectionGroupController;
use App\Http\Controllers\MemoController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectActivationRequestController;
use App\Http\Controllers\ProjectSelectionController;
use App\Http\Controllers\Setup\InspectionGroupController as SetupInspectionGroupController;
use App\Http\Controllers\Setup\ProjectSetupController;
use App\Http\Controllers\TemporaryPasswordController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/request-aktivasi-proyek', [ProjectActivationRequestController::class, 'create'])
        ->name('project-activation-request.create');
    Route::post('/request-aktivasi-proyek', [ProjectActivationRequestController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('project-activation-request.store');
});

Route::get('/verifikasi/{token}', [VerificationController::class, 'show'])->name('verification.show');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/password/change', [ChangePasswordController::class, 'show'])->name('password.change');
    Route::post('/password/change', [ChangePasswordController::class, 'store'])->name('password.change.store');
    Route::get('/temporary-password', [TemporaryPasswordController::class, 'show'])->name('auth.temporary-password');

    Route::get('/projects/select', [ProjectSelectionController::class, 'index'])->name('projects.select');
    Route::post('/projects/select', [ProjectSelectionController::class, 'store'])->name('projects.select.store');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::middleware('password.changed')->group(function () {
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

        Route::middleware('can:system-admin')->prefix('admin')->name('admin.')->group(function () {
            Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
            Route::get('/projects', [AdminProjectController::class, 'index'])->name('projects.index');
            Route::post('/projects', [AdminProjectController::class, 'store'])->name('projects.store');
            Route::get('/projects/{project}', [AdminProjectController::class, 'show'])->name('projects.show');
            Route::post('/projects/{project}/admin', [AdminProjectController::class, 'assignAdmin'])->name('projects.assign-admin');
            Route::post('/projects/{project}/archive', [AdminProjectController::class, 'archive'])->name('projects.archive');
            Route::post('/projects/{project}/restore', [AdminProjectController::class, 'restore'])->name('projects.restore');

            Route::get('/request-aktivasi-proyek', [AdminProjectActivationRequestController::class, 'index'])
                ->name('project-activation-requests.index');
            Route::post('/request-aktivasi-proyek/{projectActivationRequest}/processed', [AdminProjectActivationRequestController::class, 'markProcessed'])
                ->name('project-activation-requests.processed');
            Route::post('/request-aktivasi-proyek/{projectActivationRequest}/pending', [AdminProjectActivationRequestController::class, 'markPending'])
                ->name('project-activation-requests.pending');

            Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
            Route::get('/users/{user}', [AdminUserController::class, 'show'])
                ->name('users.show');
            Route::post('/users/reset-password', [AdminUserController::class, 'resetPassword'])->name('users.reset-password');
            Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
            Route::post('/users/{user}/deactivate', [AdminUserController::class, 'deactivate'])->name('users.deactivate');
            Route::post('/users/{user}/activate', [AdminUserController::class, 'activate'])->name('users.activate');
        });

        Route::middleware('project.selected')->group(function () {
            Route::get('/', [HomeController::class, 'index'])->name('home');
            Route::get('/home/inspector-report/pdf', [HomeController::class, 'exportInspectorReportPdf'])->name('home.inspector-report.pdf');
            Route::get('/report', [HomeController::class, 'report'])->name('reports.show');

            // Temuan — urutan penting: static routes dulu, baru wildcard
            Route::get('/findings', [InspectionController::class, 'index'])->name('findings.index');
            Route::get('/findings/create', [InspectionController::class, 'create'])->name('findings.create');
            Route::get('/findings/photo/{photo}', [InspectionController::class, 'photo'])->name('findings.photo');
            Route::get('/findings/export', [InspectionController::class, 'export'])->name('findings.export');
            Route::post('/findings/work-packages', [InspectionController::class, 'storeWorkPackage'])->name('findings.work-packages.store');
            Route::post('/findings/work-areas', [InspectionController::class, 'storeWorkArea'])->name('findings.work-areas.store');
            Route::post('/findings', [InspectionController::class, 'store'])->name('findings.store');
            Route::get('/findings/{inspection}/pdf', [InspectionController::class, 'pdf'])->name('findings.pdf');
            Route::get('/findings/{inspection}', [InspectionController::class, 'show'])->name('findings.show');
            Route::post('/inspections/{inspection}/move-group', [InspectionGroupController::class, 'moveGroup'])->name('inspections.move-group');
            Route::post('/inspections/{inspection}/close', [InspectionGroupController::class, 'close'])->name('inspections.close');
            Route::post('/inspections/{inspection}/reopen', [InspectionGroupController::class, 'reopen'])->name('inspections.reopen');

            Route::redirect('/dashboard', '/', 301)->name('dashboard');

            Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
            Route::get('/approvals/{approval}', [ApprovalController::class, 'show'])->name('approvals.show');

            Route::get(
                '/projects/settings',
                [ProjectSetupController::class, 'settings']
            )->name('projects.settings');
            Route::get('/projects/{project}/setup', [ProjectSetupController::class, 'edit'])->name('projects.setup.edit');

            // Memo — urutan penting: static routes dulu, baru wildcard
            Route::get('/memos', [MemoController::class, 'index'])->name('memos.index');
            Route::get('/memos/create', [MemoController::class, 'create'])->name('memos.create');
            Route::get('/memos/photo/{photo}', [MemoController::class, 'photo'])->name('memos.photo');
            Route::get('/memos/export', [MemoController::class, 'export'])->name('memos.export');
            Route::post('/memos/aspects', [MemoController::class, 'storeAspect'])->name('memos.aspects.store');
            Route::post('/memos', [MemoController::class, 'store'])->name('memos.store');
            Route::get('/memos/{memo}/edit', [MemoController::class, 'edit'])->name('memos.edit');
            Route::get('/memos/{memo}/pdf', [MemoController::class, 'pdf'])->name('memos.pdf');
            Route::put('/memos/{memo}', [MemoController::class, 'update'])->name('memos.update');
            Route::post('/memos/{memo}/submit', [MemoController::class, 'submit'])->name('memos.submit');
            Route::post('/memos/{memo}/cancel-submission', [MemoController::class, 'cancelSubmission'])->name('memos.submission.cancel');
            Route::post('/memos/{memo}/approve', [MemoController::class, 'approve'])->name('memos.approve');
            Route::post('/memos/{memo}/reject', [MemoController::class, 'reject'])->name('memos.reject');
            Route::get('/memos/{memo}', [MemoController::class, 'show'])->name('memos.show');
            Route::post('/memos/{memo}/received', [MemoController::class, 'markReceived'])->name('memos.received');
            Route::post('/memos/{memo}/close', [MemoController::class, 'close'])->name('memos.close');

            Route::post('/setup/projects/{project}/groups', [SetupInspectionGroupController::class, 'store'])->name('setup.groups.store');
            Route::put('/setup/groups/{group}', [SetupInspectionGroupController::class, 'update'])->name('setup.groups.update');
            Route::delete('/setup/groups/{group}', [SetupInspectionGroupController::class, 'destroy'])->name('setup.groups.destroy');
            Route::put('/setup/groups/{group}/members', [SetupInspectionGroupController::class, 'syncMembers'])->name('setup.groups.members');

            Route::prefix('setup/projects/{project}')->name('setup.')->group(function () {
                Route::get('/', [ProjectSetupController::class, 'show'])->name('show');
                Route::get('/members/{user}', [ProjectSetupController::class, 'showMember'])->name('members.show');
                Route::post('/members', [ProjectSetupController::class, 'storeMember'])->name('members.store');
                Route::put('/members/{user}', [ProjectSetupController::class, 'updateMember'])->name('members.update');
                Route::delete('/members/{user}', [ProjectSetupController::class, 'removeMember'])->name('members.destroy');
                Route::post('/members/{user}/reset-password', [ProjectSetupController::class, 'resetPassword'])->name('members.reset-password');
                Route::post('/members/temporary-passwords/clear', [ProjectSetupController::class, 'clearTemporaryPasswords'])->name('members.temporary-passwords.clear');
                Route::put('/categories', [ProjectSetupController::class, 'updateCategories'])->name('categories.update');
                Route::put('/work-master', [ProjectSetupController::class, 'updateWorkMaster'])->name('work-master.update');
                Route::delete('/work-packages/{workPackage}', [ProjectSetupController::class, 'destroyWorkPackage'])->name('work-packages.destroy');
                Route::delete('/work-areas/{workArea}', [ProjectSetupController::class, 'destroyWorkArea'])->name('work-areas.destroy');
                Route::put('/number-format', [ProjectSetupController::class, 'updateNumberFormat'])->name('number-format.update');
                Route::put('/approval', [ProjectSetupController::class, 'updateApproval'])->name('approval.update');
                Route::post('/activate', [ProjectSetupController::class, 'activate'])->name('activate');
            });
        });
    });
});
