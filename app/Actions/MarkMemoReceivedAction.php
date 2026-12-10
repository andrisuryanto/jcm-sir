<?php

namespace App\Actions;

use App\Enums\MemoStatus;
use App\Models\Memo;
use App\Models\User;
use App\Services\MemoService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarkMemoReceivedAction
{
    public function __construct(private readonly MemoService $memos) {}

    public function execute(User $actor, Memo $memo, string $receivedAt): Memo
    {
        if ($memo->status !== MemoStatus::Open || ! $this->memos->isPublished($memo)) {
            throw ValidationException::withMessages([
                'received_at' => 'Hanya memo Open yang sudah terbit yang dapat ditandai diterima.',
            ]);
        }

        if ($memo->received_at !== null) {
            throw ValidationException::withMessages([
                'received_at' => 'Memo sudah ditandai diterima.',
            ]);
        }

        return DB::transaction(function () use ($actor, $memo, $receivedAt): Memo {
            $memo->received_at = now()->parse($receivedAt)->startOfDay();
            $memo->save();

            $this->memos->recordStatus(
                $memo,
                MemoStatus::Open,
                MemoStatus::Open,
                $actor,
                'Tanggal diterima kontraktor dicatat: '.$memo->received_at->toDateString(),
            );

            return $memo;
        });
    }
}
