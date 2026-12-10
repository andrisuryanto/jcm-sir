<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\MemoStatus;
use App\Services\MemoService;
use Carbon\CarbonInterface;
use Database\Factories\MemoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Memo extends Model
{
    /** @use HasFactory<MemoFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'project_id',
        'inspection_id',
        'document_number',
        'approval_status',
        'aspect_id',
        'created_by',
        'issuer_name',
        'issuer_position',
        'addressee',
        'attention_to',
        'work_name',
        'work_package_id',
        'work_name_needs_review',
        'work_area',
        'body',
        'instruction',
        'cc',
        'deadline_days',
        'issued_at',
        'received_at',
        'status',
        'closed_at',
        'closed_by',
        'closing_note',
        'updated_by',
        'extra_data',
    ];

    protected static function booted(): void
    {
        static::created(function (Memo $memo): void {
            if ($memo->aspect_id !== null) {
                $memo->aspects()->syncWithoutDetaching([$memo->aspect_id]);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => MemoStatus::class,
            'approval_status' => ApprovalStatus::class,
            'issued_at' => 'date',
            'received_at' => 'date',
            'closed_at' => 'datetime',
            'work_name_needs_review' => 'boolean',
            'cc' => 'array',
            'extra_data' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(Inspection::class);
    }

    public function workPackage(): BelongsTo
    {
        return $this->belongsTo(WorkPackage::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject')->latest('id');
    }

    public function aspect(): BelongsTo
    {
        return $this->belongsTo(MemoAspect::class, 'aspect_id');
    }

    public function aspects(): BelongsToMany
    {
        return $this->belongsToMany(
            MemoAspect::class,
            'memo_aspect_assignments',
            'memo_id',
            'aspect_id',
        )->withTimestamps();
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
        return $this->hasMany(MemoPhoto::class)->orderBy('sort_order')->orderBy('id');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(MemoStatusLog::class)->latest('id');
    }

    public function approvals(): MorphMany
    {
        return $this->morphMany(Approval::class, 'approvable')->latest('round');
    }

    public function isPublished(): bool
    {
        return app(MemoService::class)->isPublished($this);
    }

    /** BM-05: tenggat dihitung, tidak disimpan. */
    public function deadlineAt(): ?CarbonInterface
    {
        $base = $this->received_at?->copy()
            ?? $this->issued_at?->copy()
            ?? $this->created_at?->copy();

        return $base?->addDays($this->deadline_days);
    }

    /** BM-06: terlambat adalah keadaan turunan, bukan status tersimpan. */
    public function isOverdue(): bool
    {
        return $this->status === MemoStatus::Open
            && ($this->daysUntilDeadline() ?? 0) < 0;
    }

    /** N-10: penanda H-3 sampai hari-H, bukan status tersimpan. */
    public function isDueSoon(): bool
    {
        $days = $this->daysUntilDeadline();

        return $this->status === MemoStatus::Open
            && $days !== null
            && $days >= 0
            && $days <= 3;
    }

    /** Sisa hari menuju tenggat; negatif bila sudah lewat. */
    public function daysUntilDeadline(): ?int
    {
        $deadline = $this->deadlineAt();

        if ($deadline === null) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays(
            $deadline->copy()->startOfDay(),
            false,
        );
    }

    public function needsReceiptConfirmation(): bool
    {
        return $this->status === MemoStatus::Open && $this->received_at === null;
    }

    public function needsReceiptReminder(): bool
    {
        if (! $this->needsReceiptConfirmation()) {
            return false;
        }

        $issuedAt = $this->issued_at?->copy()->startOfDay()
            ?? $this->created_at?->copy()->startOfDay();

        return $issuedAt !== null
            && $issuedAt->lessThanOrEqualTo(now()->subDay()->startOfDay());
    }

    public function scopeForProject(Builder $query, int $projectId): Builder
    {
        return $query->where('project_id', $projectId);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', MemoStatus::Open->value);
    }

    public function scopeClosed(Builder $query): Builder
    {
        return $query->where('status', MemoStatus::Closed->value);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->open()->whereRaw(
            self::deadlineDateExpression($query).' < ?',
            [now()->toDateString()],
        );
    }

    /** N-10: tenggat H-3 sampai hari-H. */
    public function scopeDueSoon(Builder $query): Builder
    {
        $expression = self::deadlineDateExpression($query);

        return $query->open()
            ->whereRaw($expression.' >= ?', [now()->toDateString()])
            ->whereRaw($expression.' <= ?', [now()->addDays(3)->toDateString()]);
    }

    private static function deadlineDateExpression(Builder $query): string
    {
        return $query->getConnection()->getDriverName() === 'sqlite'
            ? "date(coalesce(received_at, issued_at), '+' || deadline_days || ' days')"
            : 'date_add(coalesce(received_at, issued_at), interval deadline_days day)';
    }
}
