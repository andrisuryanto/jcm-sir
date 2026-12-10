<?php

namespace App\Models;

use App\Enums\MemoPhotoType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemoPhoto extends Model
{
    protected $fillable = [
        'memo_id',
        'source_photo_id',
        'type',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size_bytes',
        'caption',
        'sort_order',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return ['type' => MemoPhotoType::class];
    }

    public function memo(): BelongsTo
    {
        return $this->belongsTo(Memo::class);
    }

    public function sourcePhoto(): BelongsTo
    {
        return $this->belongsTo(InspectionPhoto::class, 'source_photo_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
