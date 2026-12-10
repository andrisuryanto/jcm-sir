<?php

namespace App\Providers;

use App\Models\Approval;
use App\Models\Inspection;
use App\Models\Memo;
use App\Models\Project;
use App\Models\User;
use App\Policies\ApprovalPolicy;
use App\Policies\InspectionPolicy;
use App\Policies\MemoPolicy;
use App\Policies\ProjectPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::before(function (User $user, string $ability, array $arguments): ?bool {
            if (! $user->isSystemAdmin()) {
                return null;
            }

            if (in_array($ability, ['submit', 'cancelSubmission', 'approve', 'reject'], true)) {
                return false;
            }

            if ($ability === 'create' && in_array($arguments[0] ?? null, [Inspection::class, Memo::class], true)) {
                return false;
            }

            return true;
        });
        Gate::define('system-admin', fn (User $user): bool => $user->isSystemAdmin());

        Gate::policy(Approval::class, ApprovalPolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Inspection::class, InspectionPolicy::class);
        Gate::policy(Memo::class, MemoPolicy::class);
    }
}
