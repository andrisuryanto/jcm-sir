<?php

namespace App\Models;

use App\Enums\JobTitleLevel;
use App\Enums\LeadershipRole;
use App\Enums\ProjectRole;
use App\Enums\SystemRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'nrp',
    'name',
    'email',
    'password',
    'system_role',
    'position_title',
    'job_title_level',
    'leadership_role',
    'hris_employee_id',
    'is_active',
    'must_change_password',
    'last_login_at',
    'created_by',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const MIN_PROJECT_JOB_LEVEL = JobTitleLevel::ProjectLead->value;

    public const MAX_PROJECT_JOB_LEVEL = JobTitleLevel::Employee->value;

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'system_role' => SystemRole::class,
            'job_title_level' => 'integer',
            'leadership_role' => LeadershipRole::class,
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class)
            ->using(ProjectUser::class)
            ->withPivot(['role', 'position_title', 'added_by'])
            ->withTimestamps();
    }

    public function inspectionGroups(): BelongsToMany
    {
        return $this->belongsToMany(InspectionGroup::class, 'inspection_group_user', 'user_id', 'group_id')
            ->withTimestamps();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(self::class, 'created_by');
    }

    public function memberLogs(): HasMany
    {
        return $this->hasMany(ProjectMemberLog::class, 'user_id');
    }

    public function isSystemAdmin(): bool
    {
        return $this->system_role === SystemRole::Admin;
    }

    public function projectRoleFor(Project $project): ?ProjectRole
    {
        $membership = $this->projects()->whereKey($project->getKey())->first();

        return $membership?->pivot->role;
    }

    /** @param ProjectRole|array<int, ProjectRole> $roles */
    public function hasProjectRole(Project $project, ProjectRole|array $roles): bool
    {
        $role = $this->projectRoleFor($project);
        if ($role === null) {
            return false;
        }

        $allowed = is_array($roles) ? $roles : [$roles];

        return in_array($role, $allowed, true);
    }

    public function canBeProjectHead(): bool
    {
        return $this->job_title_level === JobTitleLevel::ProjectLead->value
            && in_array($this->leadership_role, [LeadershipRole::ProjectHead, LeadershipRole::ProjectDeputy], true);
    }

    public function isEligibleMemoApprover(Project $project): bool
    {
        if (! $this->canBeProjectHead()) {
            return false;
        }

        $membership = $project->users()->whereKey($this->getKey())->first();

        if ($membership === null) {
            return false;
        }

        return $membership->pivot->role === ProjectRole::ProjectHead
            || $this->leadership_role === LeadershipRole::ProjectHead;
    }

    public function canBeProjectMember(): bool
    {
        return self::jobLevelAllowsProjectMembership($this->job_title_level);
    }

    public static function jobLevelAllowsProjectMembership(?int $level): bool
    {
        if ($level === null) {
            return true;
        }

        return JobTitleLevel::tryFrom($level)?->canJoinProject() ?? false;
    }

    public static function normalizeNrp(string $nrp): string
    {
        return strtoupper(trim($nrp));
    }
}
