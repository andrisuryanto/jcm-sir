<?php

namespace App\Models;

use App\Enums\ApprovalDecision;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Approval extends Model
{
    protected $fillable = [
        'project_id',
        'approvable_type',
        'approvable_id',
        'round',
        'status',
        'submitted_by',
        'submitted_at',
        'decided_by',
        'decided_at',
        'decision_note',
        'verification_token',
        'approver_name',
        'approver_position',
        'approver_job_title',
        'approver_job_title_level',
    ];

    protected function casts(): array
    {
        return [
            'round' => 'integer',
            'status' => ApprovalDecision::class,
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
            'approver_job_title_level' => 'integer',
        ];
    }

    public function approvable(): MorphTo
    {
        return $this->morphTo();
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
