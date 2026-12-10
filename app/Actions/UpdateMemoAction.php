<?php

namespace App\Actions;

use App\Enums\ApprovalStatus;
use App\Enums\NotificationEvent;
use App\Models\Memo;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\NotificationResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateMemoAction
{
    public function __construct(
        private readonly ActivityLogService $logs,
        private readonly NotificationResolver $notifications,
    ) {}

    /** @param array<string, mixed> $data */
    public function execute(User $actor, Memo $memo, array $data): Memo
    {
        return DB::transaction(function () use ($actor, $memo, $data): Memo {
            $locked = Memo::query()->whereKey($memo->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->approval_status, [ApprovalStatus::Draft, ApprovalStatus::Rejected], true)) {
                throw ValidationException::withMessages([
                    'memo' => 'Hanya draft atau memo ditolak yang dapat diubah.',
                ]);
            }

            $workPackage = blank($data['work_package_id'] ?? null)
                ? null
                : $locked->project->workPackages()->findOrFail($data['work_package_id']);
            $aspectIds = array_values(array_unique(array_map(
                'intval',
                $data['aspect_ids'] ?? [$data['aspect_id']],
            )));
            $previousAspectIds = array_map(
                'intval',
                $locked->aspects()->pluck('memo_aspects.id')->all(),
            );

            $attributes = [
                'aspect_id' => $aspectIds[0],
                'addressee' => $data['addressee'],
                'attention_to' => $data['attention_to'] ?? null,
                'work_package_id' => $workPackage?->id,
                'work_name' => $workPackage?->name ?? ($data['work_name'] ?? null),
                'work_name_needs_review' => $workPackage === null || (bool) ($data['work_name_needs_review'] ?? false),
                'work_area' => $data['work_area'],
                'body' => $data['body'],
                'instruction' => $data['instruction'],
                'cc' => $data['cc'] ?? [],
                'deadline_days' => $data['deadline_days'],
            ];

            $changes = [];
            foreach ($attributes as $field => $value) {
                if ($locked->{$field} !== $value) {
                    $changes[$field] = ['from' => $locked->{$field}, 'to' => $value];
                }
            }

            $locked->fill($attributes);
            $locked->updated_by = $actor->id;

            $extra = $locked->extra_data ?? [];
            $extra['last_updated_by'] = $actor->id;
            $locked->extra_data = $extra;
            $locked->save();
            $locked->aspects()->sync($aspectIds);

            if ($previousAspectIds !== $aspectIds) {
                $changes['aspects'] = ['from' => $previousAspectIds, 'to' => $aspectIds];
            }

            if ($changes !== []) {
                $this->logs->record($locked->project, $locked, $actor, 'memo.updated', $changes);

                DB::afterCommit(fn () => $this->notifications->send(
                    NotificationEvent::MemoUpdated,
                    $locked,
                    $actor,
                ));
            }

            return $locked;
        });
    }
}
