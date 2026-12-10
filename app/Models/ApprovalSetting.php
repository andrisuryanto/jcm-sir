<?php

namespace App\Models;

use App\Enums\DocumentType;
use App\Enums\ProjectRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalSetting extends Model
{
    protected $fillable = [
        'project_id',
        'document_type',
        'is_required',
        'approver_role',
    ];

    protected function casts(): array
    {
        return [
            'document_type' => DocumentType::class,
            'is_required' => 'boolean',
            'approver_role' => ProjectRole::class,
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public static function isMemoRequired(Project $project): bool
    {
        $setting = $project->approvalSettings()
            ->where('document_type', DocumentType::Memo)
            ->first();

        return $setting?->is_required ?? true;
    }
}
