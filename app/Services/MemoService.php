<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Enums\MemoStatus;
use App\Models\Inspection;
use App\Models\Memo;
use App\Models\MemoStatusLog;
use App\Models\User;
use Carbon\CarbonInterface;

class MemoService
{
    public function __construct(private readonly DocumentNumberService $documentNumbers) {}

    /**
     * Titik pusat penerbitan memo. Phase 4 dapat memindahkan pemanggilan
     * ini ke saat persetujuan tanpa mengubah skema atau pemanggil lain.
     */
    public function issue(Memo $memo, ?CarbonInterface $issuedAt = null): void
    {
        $issuedAt ??= now();

        if ($memo->document_number === null) {
            $memo->document_number = $this->documentNumbers->next(
                $memo->project,
                $issuedAt,
                DocumentType::Memo,
            );
        }

        $memo->issued_at = $issuedAt;
        $memo->status ??= MemoStatus::Open;
        $memo->save();
    }

    public function isPublished(Memo $memo): bool
    {
        return $memo->document_number !== null;
    }

    public function recordStatus(
        Memo $memo,
        ?MemoStatus $from,
        MemoStatus $to,
        User $actor,
        ?string $note = null,
    ): void {
        MemoStatusLog::create([
            'memo_id' => $memo->id,
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'changed_by' => $actor->id,
            'note' => $note,
        ]);
    }

    public function deadlineFor(Memo $memo): ?CarbonInterface
    {
        return $memo->deadlineAt();
    }

    public function isOverdue(Memo $memo): bool
    {
        return $memo->isOverdue();
    }

    /** BM-08: SIR hanya ditutup bila semua memo terkait sudah Closed. */
    public function allMemosClosed(Inspection $inspection): bool
    {
        return $inspection->memos()
            ->whereNotNull('document_number')
            ->where('status', '!=', MemoStatus::Closed->value)
            ->doesntExist();
    }

    /** Cek untuk UI closing: memo saat ini akan segera ditutup bersama permintaan ini. */
    public function allOtherMemosClosed(Memo $memo): bool
    {
        return $memo->inspection->memos()
            ->whereKeyNot($memo->id)
            ->whereNotNull('document_number')
            ->where('status', '!=', MemoStatus::Closed->value)
            ->doesntExist();
    }
}
