<?php

namespace App\Models;

use App\Enums\ProjectActivationRequestStatus;
use Database\Factories\ProjectActivationRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectActivationRequest extends Model
{
    /** @use HasFactory<ProjectActivationRequestFactory> */
    use HasFactory;

    protected $fillable = [
        'project_code',
        'requester_nrp',
        'requester_name',
        'status',
        'processed_at',
        'processed_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProjectActivationRequestStatus::class,
            'processed_at' => 'datetime',
        ];
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
