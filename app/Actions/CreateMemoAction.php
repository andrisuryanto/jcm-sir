<?php

namespace App\Actions;

use App\Enums\ApprovalStatus;
use App\Enums\InspectionStatus;
use App\Enums\MemoPhotoType;
use App\Enums\MemoStatus;
use App\Enums\NotificationEvent;
use App\Models\ApprovalSetting;
use App\Models\Inspection;
use App\Models\InspectionPhoto;
use App\Models\Memo;
use App\Models\MemoPhoto;
use App\Models\User;
use App\Services\MemoService;
use App\Services\NotificationResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateMemoAction
{
    public function __construct(
        private readonly MemoService $memos,
        private readonly NotificationResolver $notifications,
    ) {}

    /** @param array<string, mixed> $data */
    public function execute(User $actor, Inspection $inspection, array $data): Memo
    {
        $project = $inspection->project;

        if (! $project->status->canCreateDocuments()) {
            throw ValidationException::withMessages([
                'inspection_id' => 'Proyek ini tidak aktif dan tidak dapat menerima memo baru.',
            ]);
        }

        if ($inspection->status !== InspectionStatus::Open) {
            throw ValidationException::withMessages([
                'inspection_id' => 'Memo hanya dapat dibuat dari SIR berstatus Open.',
            ]);
        }

        if ($inspection->group_id === null) {
            throw ValidationException::withMessages([
                'inspection_id' => 'SIR ini belum memiliki kelompok pemeriksaan.',
            ]);
        }

        $workPackage = blank($data['work_package_id'] ?? null)
            ? null
            : $project->workPackages()->findOrFail($data['work_package_id']);
        $workName = $workPackage?->name ?? ($data['work_name'] ?? null);
        $needsReview = $workPackage === null || (bool) ($data['work_name_needs_review'] ?? false);

        $approvalRequired = ApprovalSetting::isMemoRequired($project);
        $issuedAt = $approvalRequired
            ? null
            : now()->parse((string) ($data['issued_at'] ?? now()->toDateString()))->startOfDay();
        $aspectIds = array_values(array_unique(array_map(
            'intval',
            $data['aspect_ids'] ?? [$data['aspect_id']],
        )));

        return DB::transaction(function () use ($actor, $inspection, $data, $project, $approvalRequired, $issuedAt, $workPackage, $workName, $needsReview, $aspectIds): Memo {
            $membership = $project->users()->whereKey($actor->id)->first();

            $memo = Memo::create([
                'project_id' => $project->id,
                'inspection_id' => $inspection->id,
                'approval_status' => $approvalRequired
                    ? ApprovalStatus::Draft
                    : ApprovalStatus::NotRequired,
                'aspect_id' => $aspectIds[0],
                'created_by' => $actor->id,
                'issuer_name' => $actor->name,
                'issuer_position' => $membership?->pivot->position_title ?? $actor->position_title,
                'addressee' => $data['addressee'],
                'attention_to' => $data['attention_to'] ?? null,
                'work_package_id' => $workPackage?->id,
                'work_name' => $workName,
                'work_name_needs_review' => $needsReview,
                'work_area' => $data['work_area'],
                'body' => $data['body'],
                'instruction' => $data['instruction'],
                'cc' => $data['cc'] ?? [],
                'deadline_days' => $data['deadline_days'],
                'issued_at' => $issuedAt,
                'status' => $approvalRequired ? null : MemoStatus::Open->value,
            ]);
            $memo->aspects()->sync($aspectIds);

            if (! $approvalRequired) {
                $this->memos->issue($memo, $issuedAt ?? now());
            }

            $sourceCount = $this->attachSourcePhotos($memo, $inspection, $data, $actor);
            $this->attachUploadedPhotos($memo, $data, $actor, $sourceCount);

            if (! $approvalRequired) {
                $this->memos->recordStatus($memo, null, MemoStatus::Open, $actor);
            }

            DB::afterCommit(fn () => $this->notifications->send(
                NotificationEvent::MemoCreated,
                $memo,
                $actor,
            ));

            return $memo;
        });
    }

    /** @param array<string, mixed> $data */
    private function attachSourcePhotos(
        Memo $memo,
        Inspection $inspection,
        array $data,
        User $actor,
    ): int {
        $sourceIds = array_values(array_unique(array_map('intval', $data['source_photo_ids'] ?? [])));

        if ($sourceIds === []) {
            return 0;
        }

        $photos = InspectionPhoto::query()
            ->where('inspection_id', $inspection->id)
            ->whereIn('id', $sourceIds)
            ->orderBy('id')
            ->get();

        foreach ($photos as $index => $photo) {
            // Foto SIR dipakai ulang: hanya metadata baru, berkas fisik tidak disalin.
            MemoPhoto::create([
                'memo_id' => $memo->id,
                'source_photo_id' => $photo->id,
                'type' => MemoPhotoType::Documentation->value,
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

        return $photos->count();
    }

    /** @param array<string, mixed> $data */
    private function attachUploadedPhotos(Memo $memo, array $data, User $actor, int $offset): void
    {
        foreach ($data['photos'] ?? [] as $index => $file) {
            $path = $file->store("memos/{$memo->id}", 'local');

            MemoPhoto::create([
                'memo_id' => $memo->id,
                'source_photo_id' => null,
                'type' => MemoPhotoType::Documentation->value,
                'disk' => 'local',
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size_bytes' => $file->getSize(),
                'caption' => $data['captions'][$index] ?? null,
                'sort_order' => $offset + $index,
                'uploaded_by' => $actor->id,
            ]);
        }
    }
}
