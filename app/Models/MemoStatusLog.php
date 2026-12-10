<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemoStatusLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['memo_id', 'from_status', 'to_status', 'changed_by', 'note'];

    public function memo(): BelongsTo
    {
        return $this->belongsTo(Memo::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
