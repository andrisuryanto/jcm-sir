<?php

namespace App\Models;

use App\Enums\ProjectMemberAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectMemberLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'project_id',
        'user_id',
        'actor_id',
        'action',
        'details',
    ];

    protected function casts(): array
    {
        return [
            'action' => ProjectMemberAction::class,
            'details' => 'array',
        ];
    }

    /** @param array<string, mixed> $details */
    public static function record(
        ?Project $project,
        User $target,
        User $actor,
        ProjectMemberAction $action,
        array $details = [],
    ): self {
        return self::create([
            'project_id' => $project?->id,
            'user_id' => $target->id,
            'actor_id' => $actor->id,
            'action' => $action,
            'details' => $details === [] ? null : $details,
        ]);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
