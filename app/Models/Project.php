<?php

namespace App\Models;

use App\Enums\DocumentType;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = [
        'code',
        'name',
        'status',
        'number_format',
        'memo_number_format',
        'settings',
        'hris_project_id',
        'created_by',
        'activated_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'settings' => 'array',
            'activated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Project $project): void {
            ApprovalSetting::firstOrCreate([
                'project_id' => $project->getKey(),
                'document_type' => DocumentType::Memo,
            ], [
                'is_required' => true,
                'approver_role' => ProjectRole::ProjectHead,
            ]);

            InspectionGroup::firstOrCreate([
                'project_id' => $project->getKey(),
                'name' => 'Umum',
            ], [
                'description' => 'Kelompok default untuk seluruh personel proyek.',
                'is_default' => true,
                'is_active' => true,
            ]);
        });
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(ProjectUser::class)
            ->withPivot(['role', 'position_title', 'added_by'])
            ->withTimestamps();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(InspectionCategory::class);
    }

    public function aspects(): HasMany
    {
        return $this->hasMany(MemoAspect::class);
    }

    public function workPackages(): HasMany
    {
        return $this->hasMany(WorkPackage::class);
    }

    public function workAreas(): HasMany
    {
        return $this->hasMany(WorkArea::class);
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(Inspection::class);
    }

    public function memos(): HasMany
    {
        return $this->hasMany(Memo::class);
    }

    public function memberLogs(): HasMany
    {
        return $this->hasMany(ProjectMemberLog::class);
    }

    public function approvalSettings(): HasMany
    {
        return $this->hasMany(ApprovalSetting::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class);
    }

    public function inspectionGroups(): HasMany
    {
        return $this->hasMany(InspectionGroup::class)->orderBy('is_default', 'desc')->orderBy('name');
    }

    public function projectAdmins(): BelongsToMany
    {
        return $this->users()->wherePivot('role', 'project_admin');
    }
}
