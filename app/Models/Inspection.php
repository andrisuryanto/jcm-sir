<?php

namespace App\Models;

use App\Enums\InspectionStatus;
use App\Enums\PhotoType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Inspection extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'project_id',
        'document_number',
        'category_id',
        'group_id',
        'created_by',
        'inspector_name',
        'inspector_position',
        'inspected_at',
        'work_area',
        'work_name',
        'work_package_id',
        'work_area_id',
        'description',
        'follow_up',
        'status',
        'closed_at',
        'closed_by',
        'closing_note',
        'updated_by',
        'extra_data',
    ];

    protected function casts(): array
    {
        return [
            'status' => InspectionStatus::class,
            'inspected_at' => 'datetime',
            'closed_at' => 'datetime',
            'extra_data' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(InspectionCategory::class, 'category_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(InspectionGroup::class, 'group_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject')->latest('id');
    }

    public function workPackage(): BelongsTo
    {
        return $this->belongsTo(WorkPackage::class);
    }

    public function workAreaMaster(): BelongsTo
    {
        return $this->belongsTo(WorkArea::class, 'work_area_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(InspectionPhoto::class)->orderBy('sort_order');
    }

    public function findingPhotos(): HasMany
    {
        return $this->photos()->where('type', PhotoType::Finding->value);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(InspectionStatusLog::class)->latest('id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(InspectionReport::class)->orderByDesc('version');
    }

    /** BM-02: satu SIR dapat memiliki banyak memo. */
    public function memos(): HasMany
    {
        return $this->hasMany(Memo::class);
    }

    public function scopeForProject(Builder $query, int $projectId): Builder
    {
        return $query->where('project_id', $projectId);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', InspectionStatus::Open->value);
    }
}
