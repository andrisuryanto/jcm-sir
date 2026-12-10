<?php

namespace App\Actions;

use App\Enums\InspectionStatus;
use App\Enums\MemoPhotoType;
use App\Enums\MemoStatus;
use App\Enums\NotificationEvent;
use App\Enums\PhotoType;
use App\Models\Inspection;
use App\Models\InspectionPhoto;
use App\Models\InspectionStatusLog;
use App\Models\Memo;
use App\Models\MemoPhoto;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\MemoService;
use App\Services\NotificationResolver;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CloseInspectionAction
{
    public function __construct(
        private readonly ActivityLogService $logs,
        private readonly MemoService $memos,
        private readonly NotificationResolver $notifications,
    ) {}

    /** @param Collection<int, MemoPhoto>|null $evidencePhotos */
    public function execute(
        User $actor,
        Inspection $inspection,
        ?string $closingNote,
        ?Collection $evidencePhotos = null,
    ): Inspection {
        if ($inspection->status !== InspectionStatus::Open) {
            throw ValidationException::withMessages([
                'close_inspection' => 'SIR ini sudah ditutup.',
            ]);
        }

        if (! $this->memos->allMemosClosed($inspection)) {
            throw ValidationException::withMessages([
                'close_inspection' => 'Semua memo pada SIR ini harus Closed sebelum SIR ditutup.',
            ]);
        }

        $evidencePhotos ??= $inspection->memos()
            ->where('status', MemoStatus::Closed->value)
            ->with('photos')
            ->get()
            ->flatMap(fn (Memo $memo) => $memo->photos->where('type', MemoPhotoType::Evidence));

        return DB::transaction(function () use ($actor, $inspection, $closingNote, $evidencePhotos): Inspection {
            $inspection->update([
                'status' => InspectionStatus::Closed->value,
                'closed_at' => now(),
                'closed_by' => $actor->id,
                'closing_note' => $closingNote,
                'updated_by' => $actor->id,
            ]);

            // Pakai berkas bukti memo yang sama; hanya dibuat baris foto SIR baru.
            foreach ($evidencePhotos as $index => $photo) {
                InspectionPhoto::create([
                    'inspection_id' => $inspection->id,
                    'type' => PhotoType::Closing->value,
                    'disk' => $photo->disk,
                    'path' => $photo->path,
                    'original_name' => $photo->original_name,
                    'mime_type' => $photo->mime_type,
                    'size_bytes' => $photo->size_bytes,
                    'caption' => $photo->caption,
                    'sort_order' => $index,
                    'uploaded_by' => $actor->id,
                ]);
            }

            InspectionStatusLog::create([
                'inspection_id' => $inspection->id,
                'from_status' => InspectionStatus::Open->value,
                'to_status' => InspectionStatus::Closed->value,
                'changed_by' => $actor->id,
                'note' => $closingNote,
            ]);

            $this->logs->record($inspection->project, $inspection, $actor, 'inspection.closed', [
                'status' => [
                    'from' => InspectionStatus::Open->value,
                    'to' => InspectionStatus::Closed->value,
                ],
                'closing_note' => $closingNote,
            ]);

            DB::afterCommit(fn () => $this->notifications->send(
                NotificationEvent::DocumentClosed,
                $inspection,
                $actor,
                null,
                ['closing_note' => $closingNote],
            ));

            return $inspection;
        });
    }
}
