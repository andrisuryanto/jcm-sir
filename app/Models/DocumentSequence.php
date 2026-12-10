<?php

namespace App\Models;

use App\Enums\DocumentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentSequence extends Model
{
    protected $fillable = ['project_id', 'document_type', 'year', 'last_number'];

    protected function casts(): array
    {
        return ['document_type' => DocumentType::class];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
