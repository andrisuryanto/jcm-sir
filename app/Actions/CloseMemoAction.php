<?php

namespace App\Actions;

use App\Enums\MemoPhotoType;
use App\Enums\MemoStatus;
use App\Enums\NotificationEvent;
use App\Models\Memo;
use App\Models\MemoPhoto;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\MemoService;
use App\Services\NotificationResolver;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CloseMemoAction
{
    public function __construct(
        private readonly ActivityLogService $logs,
        private readonly MemoService $memos,
        private readonly CloseInspectionAction $closeInspection,
        private readonly NotificationResolver $notifications,
    ) {}

    /** @param array<string, mixed> $data
     * @return array{memo: Memo, inspection_closed: bool}
     */
    public function execute(User $actor, Memo $memo, array $data): array
    {
        if ($memo->status !== MemoStatus::Open || ! $this->memos->isPublished($memo)) {
            throw ValidationException::withMessages([
                'evidence' => 'Hanya memo Open yang sudah terbit yang dapat di-closing.',
            ]);
        }

        if ($memo->received_at === null) {
            throw ValidationException::withMessages([
                'received_at' => 'Memo harus ditandai diterima sebelum di-closing.',
            ]);
        }

        return DB::transaction(function () use ($actor, $memo, $data): array {
            $evidence = $this->storeEvidence($memo, $data, $actor);

            $memo->update([
                'status' => MemoStatus::Closed->value,
                'closed_at' => now(),
                'closed_by' => $actor->id,
                'closing_note' => $data['closing_note'] ?? null,
                'updated_by' => $actor->id,
            ]);

            $this->logs->record($memo->project, $memo, $actor, 'memo.closed', [
                'status' => [
                    'from' => MemoStatus::Open->value,
                    'to' => MemoStatus::Closed->value,
                ],
                'closing_note' => $data['closing_note'] ?? null,
            ]);

            $this->memos->recordStatus(
                $memo,
                MemoStatus::Open,
                MemoStatus::Closed,
                $actor,
                $data['closing_note'] ?? null,
            );

            $inspectionClosed = false;
            if ((bool) ($data['close_inspection'] ?? false)) {
                $this->closeInspection->execute(
                    $actor,
                    $memo->inspection,
                    $data['closing_note'] ?? null,
                    $evidence,
                );
                $inspectionClosed = true;
            }

            DB::afterCommit(fn () => $this->notifications->send(
                NotificationEvent::DocumentClosed,
                $memo,
                $actor,
                null,
                ['closing_note' => $data['closing_note'] ?? null],
            ));

            return ['memo' => $memo, 'inspection_closed' => $inspectionClosed];
        });
    }

    /** @param array<string, mixed> $data
     * @return Collection<int, MemoPhoto>
     */
    private function storeEvidence(Memo $memo, array $data, User $actor): Collection
    {
        $photos = collect();

        foreach ($data['evidence'] as $index => $file) {
            $path = $file->store("memos/{$memo->id}/closing", 'local');

            $photos->push(MemoPhoto::create([
                'memo_id' => $memo->id,
                'source_photo_id' => null,
                'type' => MemoPhotoType::Evidence->value,
                'disk' => 'local',
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size_bytes' => $file->getSize(),
                'caption' => $data['captions'][$index] ?? null,
                'sort_order' => $index,
                'uploaded_by' => $actor->id,
            ]));
        }

        return $photos;
    }
}
